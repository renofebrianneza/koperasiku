<?php

namespace App\Http\Controllers;

use App\Models\Anggota;
use App\Models\Angsuran;
use App\Models\Pinjaman;
use App\Models\Simpanan;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        return $user->role === 'user'
            ? $this->dashboardAnggota($user)
            : $this->dashboardPengelola();
    }

    private function dashboardPengelola()
    {
        $aktifQuery = fn () => Angsuran::whereHas('pinjaman', fn ($q) => $q->where('status', Pinjaman::STATUS_DICAIRKAN));

        $totalSimpanan = (float) Simpanan::where('status', 'diverifikasi')->sum('nominal');
        $simpananPerJenis = Simpanan::where('status', 'diverifikasi')
            ->selectRaw('jenis, SUM(nominal) as total')
            ->groupBy('jenis')
            ->pluck('total', 'jenis');

        $tagihanAktif = (float) $aktifQuery()->sum('jumlah_tagihan');
        $dibayarAktif = (float) $aktifQuery()->sum('jumlah_bayar');

        $terlambat = $aktifQuery()
            ->where('status', '!=', Angsuran::STATUS_LUNAS)
            ->whereDate('jatuh_tempo', '<', today());

        $stat = [
            'anggota_aktif' => Anggota::where('status', 'aktif')->count(),
            'anggota_total' => Anggota::count(),
            'total_simpanan' => $totalSimpanan,
            'pinjaman_berjalan' => Pinjaman::where('status', Pinjaman::STATUS_DICAIRKAN)->count(),
            'sisa_pinjaman' => max(0, $tagihanAktif - $dibayarAktif),
            'pinjaman_diajukan' => Pinjaman::where('status', Pinjaman::STATUS_DIAJUKAN)->count(),
            'pinjaman_disetujui' => Pinjaman::where('status', Pinjaman::STATUS_DISETUJUI)->count(),
            'simpanan_menunggu' => Simpanan::where('status', 'menunggu')->count(),
            'angsuran_terlambat' => (clone $terlambat)->count(),
            'nominal_terlambat' => (float) (clone $terlambat)->sum('jumlah_tagihan'),
        ];

        $pinjamanPerStatus = Pinjaman::selectRaw('status, COUNT(*) as jumlah')
            ->groupBy('status')
            ->pluck('jumlah', 'status');

        // Simpanan terverifikasi 6 bulan terakhir (dikelompokkan di PHP agar tidak bergantung jenis database).
        $awal = now()->subMonths(5)->startOfMonth();
        $perBulan = Simpanan::where('status', 'diverifikasi')
            ->where('tanggal_transaksi', '>=', $awal)
            ->get(['nominal', 'tanggal_transaksi'])
            ->groupBy(fn ($s) => $s->tanggal_transaksi->format('Y-m'));

        $grafik = ['label' => [], 'nilai' => []];
        for ($i = 0; $i < 6; $i++) {
            $bulan = $awal->copy()->addMonths($i);
            $grafik['label'][] = $bulan->translatedFormat('M Y');
            $grafik['nilai'][] = (float) ($perBulan[$bulan->format('Y-m')] ?? collect())->sum('nominal');
        }

        $jatuhTempo = Angsuran::with('pinjaman.anggota')
            ->whereHas('pinjaman', fn ($q) => $q->where('status', Pinjaman::STATUS_DICAIRKAN))
            ->where('status', '!=', Angsuran::STATUS_LUNAS)
            ->whereDate('jatuh_tempo', '<=', today()->addDays(7))
            ->orderBy('jatuh_tempo')
            ->limit(6)
            ->get();

        $pinjamanTerbaru = Pinjaman::with('anggota')->latest()->limit(5)->get();

        return view('dashboard', [
            'mode' => 'pengelola',
            'stat' => $stat,
            'simpananPerJenis' => $simpananPerJenis,
            'pinjamanPerStatus' => $pinjamanPerStatus,
            'grafik' => $grafik,
            'jatuhTempo' => $jatuhTempo,
            'pinjamanTerbaru' => $pinjamanTerbaru,
        ]);
    }

    private function dashboardAnggota($user)
    {
        // Anggota dicocokkan lewat email (belum ada relasi user_id).
        $anggota = Anggota::where('email', $user->email)->first();

        if (! $anggota) {
            return view('dashboard', ['mode' => 'anggota', 'anggota' => null]);
        }

        $pinjamanAktif = $anggota->pinjaman()
            ->where('status', Pinjaman::STATUS_DICAIRKAN)
            ->with('angsuran')
            ->get();

        $angsuranBerikut = Angsuran::whereIn('pinjaman_id', $pinjamanAktif->pluck('id'))
            ->where('status', '!=', Angsuran::STATUS_LUNAS)
            ->orderBy('jatuh_tempo')
            ->first();

        return view('dashboard', [
            'mode' => 'anggota',
            'anggota' => $anggota,
            'simpananPerJenis' => $anggota->simpanan()->where('status', 'diverifikasi')
                ->selectRaw('jenis, SUM(nominal) as total')->groupBy('jenis')->pluck('total', 'jenis'),
            'pinjamanAktif' => $pinjamanAktif,
            'sisaPinjaman' => (float) $pinjamanAktif->sum(fn ($p) => $p->sisaTagihan()),
            'angsuranBerikut' => $angsuranBerikut,
            'riwayatPinjaman' => $anggota->pinjaman()->latest()->limit(5)->get(),
        ]);
    }
}
