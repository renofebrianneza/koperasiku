<?php

namespace App\Http\Controllers;

use App\Exports\LaporanAngsuranExport;
use App\Exports\LaporanPinjamanExport;
use App\Exports\LaporanSimpananExport;
use App\Models\Angsuran;
use App\Models\Pinjaman;
use App\Models\Simpanan;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Maatwebsite\Excel\Facades\Excel;

class LaporanController extends Controller
{
    /* ------------------------------------------------------------------ */
    /*  Filter                                                             */
    /* ------------------------------------------------------------------ */

    /** Validasi & ambil rentang tanggal dari form filter. */
    private function periode(Request $request): array
    {
        $request->validate([
            'tanggal_mulai' => ['nullable', 'date'],
            'tanggal_akhir' => ['nullable', 'date', 'after_or_equal:tanggal_mulai'],
        ], [
            'tanggal_akhir.after_or_equal' => 'Tanggal akhir tidak boleh sebelum tanggal mulai.',
        ]);

        return [$request->input('tanggal_mulai'), $request->input('tanggal_akhir')];
    }

    private function cariNama(Builder $q, Request $request, string $relasi): Builder
    {
        return $q->when($request->filled('q'), fn (Builder $b) => $b->whereHas(
            $relasi,
            fn ($a) => $a->where('nama', 'like', '%'.$request->q.'%')
        ));
    }

    // Pinjaman: periode = tanggal pengajuan. Hanya filter (dipakai juga oleh rekap).
    private function filterPinjaman(Request $request): Builder
    {
        [$mulai, $akhir] = $this->periode($request);
        $request->validate(['status' => ['nullable', Rule::in(['diajukan', 'disetujui', 'ditolak', 'dicairkan', 'lunas'])]]);

        $q = Pinjaman::query()
            ->when($mulai, fn ($q) => $q->whereDate('created_at', '>=', $mulai))
            ->when($akhir, fn ($q) => $q->whereDate('created_at', '<=', $akhir))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status));

        return $this->cariNama($q, $request, 'anggota');
    }

    private function queryPinjaman(Request $request): Builder
    {
        return $this->filterPinjaman($request)
            ->with('anggota')
            ->withSum('angsuran as total_tagihan', 'jumlah_tagihan')
            ->withSum('angsuran as total_dibayar', 'jumlah_bayar')
            ->latest();
    }

    // Simpanan: periode = tanggal transaksi.
    private function querySimpanan(Request $request): Builder
    {
        [$mulai, $akhir] = $this->periode($request);
        $request->validate([
            'status' => ['nullable', Rule::in(['menunggu', 'diverifikasi'])],
            'jenis' => ['nullable', Rule::in(['pokok', 'wajib', 'sukarela'])],
        ]);

        $q = Simpanan::with('anggota')
            ->when($mulai, fn ($q) => $q->whereDate('tanggal_transaksi', '>=', $mulai))
            ->when($akhir, fn ($q) => $q->whereDate('tanggal_transaksi', '<=', $akhir))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->when($request->filled('jenis'), fn ($q) => $q->where('jenis', $request->jenis));

        return $this->cariNama($q, $request, 'anggota')->latest('tanggal_transaksi');
    }

    // Angsuran: periode = tanggal jatuh tempo (agar angsuran yang belum dibayar ikut tercakup).
    private function queryAngsuran(Request $request): Builder
    {
        [$mulai, $akhir] = $this->periode($request);
        $request->validate(['status' => ['nullable', Rule::in(['belum_bayar', 'terlambat', 'lunas'])]]);
        $status = $request->input('status');

        $q = Angsuran::with('pinjaman.anggota')
            ->when($mulai, fn ($q) => $q->whereDate('jatuh_tempo', '>=', $mulai))
            ->when($akhir, fn ($q) => $q->whereDate('jatuh_tempo', '<=', $akhir))
            ->when($status === 'lunas', fn ($q) => $q->where('status', Angsuran::STATUS_LUNAS))
            ->when($status === 'belum_bayar', fn ($q) => $q->where('status', '!=', Angsuran::STATUS_LUNAS))
            ->when($status === 'terlambat', fn ($q) => $q
                ->where('status', '!=', Angsuran::STATUS_LUNAS)
                ->whereDate('jatuh_tempo', '<', today()));

        return $this->cariNama($q, $request, 'pinjaman.anggota')
            ->orderBy('jatuh_tempo')
            ->orderBy('id');
    }

    /** Rekap dihitung di database atas seluruh hasil filter (bukan hanya halaman yang tampil). */
    private function rekapPinjaman(Request $request)
    {
        return $this->filterPinjaman($request)
            ->selectRaw('
                COUNT(*) as jumlah_transaksi,
                COALESCE(SUM(jumlah_pengajuan), 0) as total_pengajuan,
                COALESCE(SUM(jumlah_disetujui), 0) as total_disetujui
            ')->first();
    }

    private function rekapSimpanan(Request $request)
    {
        // Rekap penerimaan hanya transaksi yang sudah diverifikasi.
        return $this->querySimpanan($request)->reorder()->setEagerLoads([])
            ->where('status', 'diverifikasi')
            ->selectRaw("
                COUNT(*) as jumlah_transaksi,
                COALESCE(SUM(nominal), 0) as total_simpanan,
                COALESCE(SUM(CASE WHEN jenis = 'pokok' THEN nominal ELSE 0 END), 0) as total_pokok,
                COALESCE(SUM(CASE WHEN jenis = 'wajib' THEN nominal ELSE 0 END), 0) as total_wajib,
                COALESCE(SUM(CASE WHEN jenis = 'sukarela' THEN nominal ELSE 0 END), 0) as total_sukarela
            ")->first();
    }

    private function rekapAngsuran(Request $request)
    {
        return $this->queryAngsuran($request)->reorder()->setEagerLoads([])
            ->selectRaw("
                COUNT(*) as jumlah_transaksi,
                COALESCE(SUM(jumlah_tagihan), 0) as total_tagihan,
                COALESCE(SUM(jumlah_bayar), 0) as total_bayar,
                COALESCE(SUM(CASE WHEN jumlah_tagihan > jumlah_bayar THEN jumlah_tagihan - jumlah_bayar ELSE 0 END), 0) as total_sisa,
                COALESCE(SUM(CASE WHEN status != ? AND DATE(jatuh_tempo) < ? THEN 1 ELSE 0 END), 0) as jumlah_terlambat
            ", [Angsuran::STATUS_LUNAS, today()->toDateString()])->first();
    }

    /* ------------------------------------------------------------------ */
    /*  Halaman laporan                                                    */
    /* ------------------------------------------------------------------ */

    public function pinjaman(Request $request)
    {
        $data = $this->queryPinjaman($request)->paginate(15)->withQueryString();
        $rekap = $this->rekapPinjaman($request);

        return view('laporan.pinjaman', compact('data', 'rekap'));
    }

    public function simpanan(Request $request)
    {
        $data = $this->querySimpanan($request)->paginate(15)->withQueryString();
        $rekap = $this->rekapSimpanan($request);

        return view('laporan.simpanan', compact('data', 'rekap'));
    }

    public function angsuran(Request $request)
    {
        $data = $this->queryAngsuran($request)->paginate(15)->withQueryString();
        $rekap = $this->rekapAngsuran($request);

        return view('laporan.angsuran', compact('data', 'rekap'));
    }

    /* ------------------------------------------------------------------ */
    /*  PDF                                                                */
    /* ------------------------------------------------------------------ */

    public function pinjamanPdf(Request $request)
    {
        if ($gagal = $this->paketBelumAda(Pdf::class, 'barryvdh/laravel-dompdf')) {
            return $gagal;
        }

        return Pdf::loadView('laporan.pdf.pinjaman', [
            'data' => $this->queryPinjaman($request)->get(),
            'rekap' => $this->rekapPinjaman($request),
            'mulai' => $request->input('tanggal_mulai'),
            'akhir' => $request->input('tanggal_akhir'),
        ])->setPaper('a4', 'landscape')->download('laporan-pinjaman.pdf');
    }

    public function simpananPdf(Request $request)
    {
        if ($gagal = $this->paketBelumAda(Pdf::class, 'barryvdh/laravel-dompdf')) {
            return $gagal;
        }

        return Pdf::loadView('laporan.pdf.simpanan', [
            'data' => $this->querySimpanan($request)->get(),
            'rekap' => $this->rekapSimpanan($request),
            'mulai' => $request->input('tanggal_mulai'),
            'akhir' => $request->input('tanggal_akhir'),
        ])->setPaper('a4', 'landscape')->download('laporan-simpanan.pdf');
    }

    public function angsuranPdf(Request $request)
    {
        if ($gagal = $this->paketBelumAda(Pdf::class, 'barryvdh/laravel-dompdf')) {
            return $gagal;
        }

        return Pdf::loadView('laporan.pdf.angsuran', [
            'data' => $this->queryAngsuran($request)->get(),
            'rekap' => $this->rekapAngsuran($request),
            'mulai' => $request->input('tanggal_mulai'),
            'akhir' => $request->input('tanggal_akhir'),
        ])->setPaper('a4', 'landscape')->download('laporan-angsuran.pdf');
    }

    /* ------------------------------------------------------------------ */
    /*  Excel                                                              */
    /* ------------------------------------------------------------------ */

    public function pinjamanExcel(Request $request)
    {
        if ($gagal = $this->paketBelumAda(Excel::class, 'maatwebsite/excel')) {
            return $gagal;
        }

        return Excel::download(new LaporanPinjamanExport($this->queryPinjaman($request)->get()), 'laporan-pinjaman.xlsx');
    }

    public function simpananExcel(Request $request)
    {
        if ($gagal = $this->paketBelumAda(Excel::class, 'maatwebsite/excel')) {
            return $gagal;
        }

        return Excel::download(new LaporanSimpananExport($this->querySimpanan($request)->get()), 'laporan-simpanan.xlsx');
    }

    public function angsuranExcel(Request $request)
    {
        if ($gagal = $this->paketBelumAda(Excel::class, 'maatwebsite/excel')) {
            return $gagal;
        }

        return Excel::download(new LaporanAngsuranExport($this->queryAngsuran($request)->get()), 'laporan-angsuran.xlsx');
    }

    /** Pesan ramah bila paket composer untuk PDF/Excel belum dipasang. */
    private function paketBelumAda(string $kelas, string $paket): ?RedirectResponse
    {
        if (class_exists($kelas)) {
            return null;
        }

        return back()->with('error', "Paket {$paket} belum terpasang. Jalankan di terminal: composer require {$paket}");
    }
}
