<?php

namespace App\Http\Controllers;

use App\Models\Angsuran;
use App\Models\Pinjaman;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class AngsuranController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        $status = in_array($request->status, ['belum_bayar', 'lunas', 'terlambat'], true) ? $request->status : null;
        $perPage = in_array((int) $request->per_page, [10, 25, 50, 100], true) ? (int) $request->per_page : 10;

        $angsuran = Angsuran::with('pinjaman.anggota')
            ->when($user->role === 'user', function ($q) use ($user) {
                $q->whereHas('pinjaman.anggota', fn ($a) => $a->where('email', $user->email));
            })
            ->when($status === 'lunas', fn ($q) => $q->where('status', Angsuran::STATUS_LUNAS))
            ->when($status === 'belum_bayar', fn ($q) => $q->where('status', '!=', Angsuran::STATUS_LUNAS))
            ->when($status === 'terlambat', fn ($q) => $q
                ->where('status', '!=', Angsuran::STATUS_LUNAS)
                ->whereDate('jatuh_tempo', '<', today()))
            ->when($request->filled('q'), function ($q) use ($request) {
                $q->whereHas('pinjaman.anggota', fn ($a) => $a->where('nama', 'like', '%'.$request->q.'%'));
            })
            ->orderBy('jatuh_tempo')
            ->orderBy('id')
            ->paginate($perPage)
            ->withQueryString();

        return view('angsuran.index', compact('angsuran', 'status', 'perPage'));
    }

    public function edit(Angsuran $angsuran)
    {
        $angsuran->load('pinjaman.anggota');

        return view('angsuran.edit', compact('angsuran'));
    }

    public function update(Request $request, Angsuran $angsuran)
    {
        $data = $request->validate([
            'jatuh_tempo' => ['required', 'date'],
            'jumlah_tagihan' => ['required', 'numeric', 'min:1', 'max:1000000000000'],
            'status' => ['required', Rule::in([Angsuran::STATUS_BELUM, Angsuran::STATUS_LUNAS])],
            'jumlah_bayar' => ['nullable', 'numeric', 'min:0', 'max:1000000000000'],
            'tanggal_bayar' => ['nullable', 'date'],
        ]);

        DB::transaction(function () use ($angsuran, $data, $request) {
            $angsuran->jatuh_tempo = $data['jatuh_tempo'];
            $angsuran->jumlah_tagihan = $data['jumlah_tagihan'];
            // Bunga tetap; pokok mengikuti perubahan tagihan.
            $angsuran->bunga = min((float) $angsuran->bunga, (float) $data['jumlah_tagihan']);
            $angsuran->pokok = round((float) $data['jumlah_tagihan'] - (float) $angsuran->bunga, 2);
            $angsuran->status = $data['status'];

            if ($data['status'] === Angsuran::STATUS_LUNAS) {
                $angsuran->jumlah_bayar = ($data['jumlah_bayar'] ?? null) !== null
                    ? $data['jumlah_bayar']
                    : $data['jumlah_tagihan'];
                $angsuran->tanggal_bayar = ! empty($data['tanggal_bayar']) ? $data['tanggal_bayar'] : ($angsuran->tanggal_bayar ?? now());
                if (! $angsuran->dibayar_oleh) {
                    $angsuran->dibayar_oleh = $request->user()->id;
                }
            } else {
                $angsuran->jumlah_bayar = 0;
                $angsuran->tanggal_bayar = null;
                $angsuran->dibayar_oleh = null;
            }

            $angsuran->save();
            $angsuran->sinkronPembayaran($request->user()->id);

            $this->sinkronStatusPinjaman($angsuran->pinjaman_id);
        });

        return redirect()
            ->route('angsuran.index')
            ->with('success', 'Data angsuran berhasil diperbarui.');
    }

    public function destroy(Angsuran $angsuran)
    {
        if ($angsuran->status === Angsuran::STATUS_LUNAS) {
            return back()->with(
                'error',
                'Angsuran yang sudah lunas tidak dapat dihapus. Ubah statusnya menjadi "Belum bayar" lewat tombol Edit terlebih dahulu.'
            );
        }

        DB::transaction(function () use ($angsuran) {
            $pinjamanId = $angsuran->pinjaman_id;
            $angsuran->delete();
            $this->sinkronStatusPinjaman($pinjamanId);
        });

        return redirect()
            ->route('angsuran.index')
            ->with('success', 'Data angsuran berhasil dihapus.');
    }

    /** Samakan status pinjaman (dicairkan <-> lunas) dengan kondisi angsurannya. */
    private function sinkronStatusPinjaman(int $pinjamanId): void
    {
        $pinjaman = Pinjaman::find($pinjamanId);

        if (! $pinjaman || ! in_array($pinjaman->status, [Pinjaman::STATUS_DICAIRKAN, Pinjaman::STATUS_LUNAS], true)) {
            return;
        }

        $total = Angsuran::where('pinjaman_id', $pinjamanId)->count();
        if ($total === 0) {
            return;
        }

        $masihAda = Angsuran::where('pinjaman_id', $pinjamanId)
            ->where('status', '!=', Angsuran::STATUS_LUNAS)
            ->exists();

        $statusBaru = $masihAda ? Pinjaman::STATUS_DICAIRKAN : Pinjaman::STATUS_LUNAS;

        if ($pinjaman->status !== $statusBaru) {
            $pinjaman->status = $statusBaru;
            $pinjaman->save();
        }
    }
}
