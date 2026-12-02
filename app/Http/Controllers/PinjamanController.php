<?php

namespace App\Http\Controllers;

use App\Models\Anggota;
use App\Models\Angsuran;
use App\Models\Pinjaman;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PinjamanController extends Controller
{
    private const FILTER_STATUS = ['diajukan', 'disetujui', 'dicairkan', 'lunas', 'ditolak', 'sudah_dicairkan'];

    public function index(Request $request)
    {
        $base = fn () => Pinjaman::query()->tap(fn ($q) => $this->batasiUntukAnggota($q));

        $stat = [
            'total' => $base()->count(),
            'menunggu' => $base()->where('status', Pinjaman::STATUS_DIAJUKAN)->count(),
            'disetujui' => $base()->where('status', Pinjaman::STATUS_DISETUJUI)->count(),
            'dicairkan' => $base()->whereIn('status', [Pinjaman::STATUS_DICAIRKAN, Pinjaman::STATUS_LUNAS])->count(),
        ];

        $status = in_array($request->status, self::FILTER_STATUS, true) ? $request->status : null;
        $perPage = in_array((int) $request->per_page, [10, 25, 50, 100], true) ? (int) $request->per_page : 10;

        $pinjaman = $base()
            ->with('anggota')
            ->when($status === 'sudah_dicairkan', fn ($q) => $q->whereIn('status', [Pinjaman::STATUS_DICAIRKAN, Pinjaman::STATUS_LUNAS]))
            ->when($status && $status !== 'sudah_dicairkan', fn ($q) => $q->where('status', $status))
            ->when($request->filled('q'), function ($q) use ($request) {
                $q->whereHas('anggota', fn ($a) => $a->where('nama', 'like', '%'.$request->q.'%'));
            })
            ->latest()
            ->paginate($perPage)
            ->withQueryString();

        return view('pinjaman.index', compact('pinjaman', 'stat', 'status', 'perPage'));
    }

    public function create()
    {
        $anggota = Anggota::where('status', 'aktif')->orderBy('nama')->get();

        return view('pinjaman.create', compact('anggota'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'anggota_id' => ['required', 'exists:anggota,id'],
            'jumlah_pengajuan' => ['required', 'numeric', 'min:100000', 'max:1000000000000'],
            'bunga_persen' => ['required', 'numeric', 'min:0', 'max:100'],
            'tenor_bulan' => ['required', 'integer', 'min:1', 'max:120'],
            'keperluan' => ['nullable', 'string', 'max:500'],
        ]);

        $anggota = Anggota::findOrFail($data['anggota_id']);
        if ($anggota->status !== 'aktif') {
            return back()->withInput()->withErrors(['anggota_id' => 'Anggota tidak aktif.']);
        }

        $punyaAktif = $anggota->pinjaman()
            ->whereIn('status', [Pinjaman::STATUS_DIAJUKAN, Pinjaman::STATUS_DISETUJUI, Pinjaman::STATUS_DICAIRKAN])
            ->exists();
        if ($punyaAktif) {
            return back()->withInput()->withErrors([
                'anggota_id' => 'Anggota masih memiliki pinjaman yang diajukan/berjalan.',
            ]);
        }

        $pinjaman = new Pinjaman($data);
        $pinjaman->status = Pinjaman::STATUS_DIAJUKAN;
        $pinjaman->diajukan_oleh = $request->user()->id;
        $pinjaman->save();

        $this->notifikasi(fn ($n) => $n->pengajuanBaru($pinjaman));

        return redirect()->route('pinjaman.show', $pinjaman)
            ->with('success', 'Pengajuan pinjaman berhasil dibuat.');
    }

    public function show(Pinjaman $pinjaman)
    {
        $this->pastikanBolehLihat($pinjaman);
        $pinjaman->load(['anggota', 'angsuran.pembayar', 'angsuran.pembayaran.petugas', 'penyetuju', 'pengaju', 'pencair']);

        $simulasi = in_array($pinjaman->status, [Pinjaman::STATUS_DIAJUKAN, Pinjaman::STATUS_DISETUJUI], true)
            ? Pinjaman::hitungJadwal(
                (float) ($pinjaman->jumlah_disetujui ?? $pinjaman->jumlah_pengajuan),
                (float) $pinjaman->bunga_persen,
                (int) $pinjaman->tenor_bulan
            )
            : null;

        return view('pinjaman.show', compact('pinjaman', 'simulasi'));
    }

    /** Ubah data pinjaman: hanya saat masih diajukan / disetujui (belum ada jadwal angsuran). */
    public function edit(Pinjaman $pinjaman)
    {
        if (! $this->bisaDiedit($pinjaman)) {
            return redirect()->route('pinjaman.index')->with(
                'error',
                'Pinjaman yang sudah dicairkan, lunas, atau ditolak tidak dapat diedit.'
            );
        }

        $pinjaman->load('anggota');

        return view('pinjaman.edit', compact('pinjaman'));
    }

    public function update(Request $request, Pinjaman $pinjaman)
    {
        if (! $this->bisaDiedit($pinjaman)) {
            return redirect()->route('pinjaman.index')->with(
                'error',
                'Pinjaman yang sudah dicairkan, lunas, atau ditolak tidak dapat diedit.'
            );
        }

        $rules = [
            'jumlah_pengajuan' => ['required', 'numeric', 'min:100000', 'max:1000000000000'],
            'bunga_persen' => ['required', 'numeric', 'min:0', 'max:100'],
            'tenor_bulan' => ['required', 'integer', 'min:1', 'max:120'],
            'keperluan' => ['nullable', 'string', 'max:500'],
        ];

        if ($pinjaman->status === Pinjaman::STATUS_DISETUJUI) {
            $rules['jumlah_disetujui'] = ['required', 'numeric', 'min:100000', 'lte:jumlah_pengajuan'];
            $rules['catatan'] = ['nullable', 'string', 'max:500'];
        }

        $data = $request->validate($rules);

        $pinjaman->fill([
            'jumlah_pengajuan' => $data['jumlah_pengajuan'],
            'bunga_persen' => $data['bunga_persen'],
            'tenor_bulan' => $data['tenor_bulan'],
            'keperluan' => $data['keperluan'] ?? null,
        ]);

        if ($pinjaman->status === Pinjaman::STATUS_DISETUJUI) {
            $pinjaman->jumlah_disetujui = $data['jumlah_disetujui'];
            $pinjaman->catatan = $data['catatan'] ?? null;
        }

        $pinjaman->save();

        return redirect()
            ->route('pinjaman.index')
            ->with('success', 'Data pinjaman berhasil diperbarui.');
    }

    public function destroy(Pinjaman $pinjaman)
    {
        $punyaAngsuran = $pinjaman->angsuran()->exists();

        // Pinjaman yang sudah punya jadwal angsuran hanya boleh dihapus admin.
        if ($punyaAngsuran && auth()->user()->role !== 'admin') {
            return back()->with(
                'error',
                'Pinjaman ini sudah memiliki jadwal angsuran. Hanya admin yang dapat menghapusnya.'
            );
        }

        DB::transaction(function () use ($pinjaman) {
            // FK angsuran bersifat restrict, jadi angsuran dihapus lebih dulu.
            $pinjaman->angsuran()->delete();
            $pinjaman->delete();
        });

        return redirect()
            ->route('pinjaman.index')
            ->with('success', 'Data pinjaman berhasil dihapus.');
    }

    private function bisaDiedit(Pinjaman $pinjaman): bool
    {
        return in_array($pinjaman->status, [Pinjaman::STATUS_DIAJUKAN, Pinjaman::STATUS_DISETUJUI], true);
    }

    /** Langkah 1: pengurus/admin menyetujui (belum ada angsuran, menunggu pencairan). */
    public function approve(Request $request, Pinjaman $pinjaman)
    {
        $data = $request->validate([
            'jumlah_disetujui' => ['required', 'numeric', 'min:100000', 'max:'.$pinjaman->jumlah_pengajuan],
            'catatan' => ['nullable', 'string', 'max:500'],
        ]);

        DB::transaction(function () use ($pinjaman, $request, $data) {
            $p = Pinjaman::whereKey($pinjaman->id)->lockForUpdate()->firstOrFail();
            abort_unless($p->status === Pinjaman::STATUS_DIAJUKAN, 422, 'Pinjaman sudah diproses.');

            $p->jumlah_disetujui = $data['jumlah_disetujui'];
            $p->status = Pinjaman::STATUS_DISETUJUI;
            $p->approved_by = $request->user()->id;
            $p->tanggal_disetujui = today();
            $p->catatan = $data['catatan'] ?? null;
            $p->save();
        });

        $pinjaman->refresh();
        $this->notifikasi(fn ($n) => $n->pinjamanDisetujui($pinjaman));

        return redirect()->route('pinjaman.show', $pinjaman)
            ->with('success', 'Pinjaman disetujui. Menunggu pencairan dana.');
    }

    public function reject(Request $request, Pinjaman $pinjaman)
    {
        $data = $request->validate([
            'catatan' => ['required', 'string', 'max:500'],
        ]);

        abort_unless($pinjaman->status === Pinjaman::STATUS_DIAJUKAN, 422, 'Pinjaman sudah diproses.');

        $pinjaman->status = Pinjaman::STATUS_DITOLAK;
        $pinjaman->approved_by = $request->user()->id;
        $pinjaman->catatan = $data['catatan'];
        $pinjaman->save();

        $this->notifikasi(fn ($n) => $n->pinjamanDitolak($pinjaman));

        return redirect()->route('pinjaman.show', $pinjaman)
            ->with('success', 'Pengajuan pinjaman ditolak.');
    }

    /** Langkah 2: pengurus/admin mencairkan dana, jadwal angsuran dibuat dari tanggal pencairan. */
    public function cairkan(Request $request, Pinjaman $pinjaman)
    {
        DB::transaction(function () use ($pinjaman, $request) {
            $p = Pinjaman::whereKey($pinjaman->id)->lockForUpdate()->firstOrFail();
            abort_unless($p->status === Pinjaman::STATUS_DISETUJUI, 422, 'Pinjaman belum disetujui atau sudah dicairkan.');

            $hitung = Pinjaman::hitungJadwal(
                (float) $p->jumlah_disetujui,
                (float) $p->bunga_persen,
                (int) $p->tenor_bulan
            );

            $p->status = Pinjaman::STATUS_DICAIRKAN;
            $p->tanggal_pencairan = today();
            $p->dicairkan_oleh = $request->user()->id;
            $p->save();

            foreach ($hitung['jadwal'] as $i => $tagihan) {
                Angsuran::create([
                    'pinjaman_id' => $p->id,
                    'angsuran_ke' => $i + 1,
                    'jatuh_tempo' => today()->addMonthsNoOverflow($i + 1),
                    'jumlah_tagihan' => $tagihan,
                    'pokok' => $hitung['jadwal_pokok'][$i],
                    'bunga' => $hitung['jadwal_bunga'][$i],
                    'status' => Angsuran::STATUS_BELUM,
                ]);
            }
        });

        $pinjaman->refresh();
        $this->notifikasi(fn ($n) => $n->pinjamanDicairkan($pinjaman));

        return redirect()->route('pinjaman.show', $pinjaman)
            ->with('success', 'Dana dicairkan dan jadwal angsuran dibuat.');
    }

    public function bayar(Request $request, Pinjaman $pinjaman, Angsuran $angsuran)
    {
        abort_unless($angsuran->pinjaman_id === $pinjaman->id, 404);

        $keterangan = $request->validate(['keterangan' => ['nullable', 'string', 'max:255']])['keterangan'] ?? null;

        $pembayaran = null;

        DB::transaction(function () use ($pinjaman, $angsuran, $request, $keterangan, &$pembayaran) {
            $a = Angsuran::whereKey($angsuran->id)->lockForUpdate()->firstOrFail();
            abort_unless($pinjaman->fresh()->status === Pinjaman::STATUS_DICAIRKAN, 422, 'Pinjaman tidak aktif.');
            abort_if($a->status === Angsuran::STATUS_LUNAS, 422, 'Angsuran sudah dibayar.');

            // Angsuran harus dibayar berurutan.
            $adaSebelumnyaBelumLunas = Angsuran::where('pinjaman_id', $pinjaman->id)
                ->where('angsuran_ke', '<', $a->angsuran_ke)
                ->where('status', '!=', Angsuran::STATUS_LUNAS)
                ->exists();
            abort_if($adaSebelumnyaBelumLunas, 422, 'Bayar angsuran sebelumnya terlebih dahulu.');

            $a->jumlah_bayar = $a->jumlah_tagihan;
            $a->tanggal_bayar = now();
            $a->status = Angsuran::STATUS_LUNAS;
            $a->dibayar_oleh = $request->user()->id;
            $a->save();

            // Simpan transaksi beserta alokasi bunga & pokok (dasar kwitansi dan laporan).
            $pembayaran = $a->catatPembayaran(
                (float) $a->jumlah_tagihan,
                $a->tanggal_bayar,
                $request->user()->id,
                $keterangan
            );

            $masihAda = Angsuran::where('pinjaman_id', $pinjaman->id)
                ->where('status', '!=', Angsuran::STATUS_LUNAS)
                ->exists();
            if (! $masihAda) {
                $pinjaman->status = Pinjaman::STATUS_LUNAS;
                $pinjaman->save();
            }
        });

        $angsuran->refresh();
        $this->notifikasi(fn ($n) => $n->pembayaranAngsuran($angsuran, $pembayaran));

        return redirect()->route('pinjaman.show', $pinjaman)
            ->with('success', 'Pembayaran angsuran dicatat.');
    }

    /** User ber-role "user" hanya melihat pinjaman miliknya (dicocokkan lewat email anggota). */
    private function batasiUntukAnggota($query): void
    {
        $user = auth()->user();
        if ($user->role === 'user') {
            $query->whereHas('anggota', fn ($q) => $q->where('email', $user->email));
        }
    }

    private function pastikanBolehLihat(Pinjaman $pinjaman): void
    {
        $user = auth()->user();
        if ($user->role === 'user') {
            abort_unless($pinjaman->anggota?->email === $user->email, 403);
        }
    }
}
