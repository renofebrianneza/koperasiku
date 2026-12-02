<?php

namespace App\Http\Controllers;

use App\Models\Anggota;
use App\Models\Angsuran;
use Illuminate\Http\Request;

/**
 * Area user: hanya menampilkan transaksi milik akun yang sedang login.
 * Akun dihubungkan ke data anggota lewat kesamaan email (users.email = anggota.email),
 * sama seperti dashboard anggota.
 */
class TransaksiSayaController extends Controller
{
    public function index(Request $request)
    {
        $anggota = Anggota::where('email', $request->user()->email)->first();

        if (! $anggota) {
            return view('transaksi-saya', ['anggota' => null]);
        }

        $simpanan = $anggota->simpanan()->orderByDesc('tanggal_transaksi')->get();

        $pinjaman = $anggota->pinjaman()
            ->withSum('angsuran as total_tagihan', 'jumlah_tagihan')
            ->withSum('angsuran as total_dibayar', 'jumlah_bayar')
            ->latest()
            ->get();

        $angsuran = Angsuran::with('pinjaman')
            ->whereIn('pinjaman_id', $pinjaman->pluck('id'))
            ->orderBy('jatuh_tempo')
            ->orderBy('id')
            ->get();

        return view('transaksi-saya', [
            'anggota' => $anggota,
            'simpanan' => $simpanan,
            'totalSimpanan' => (float) $simpanan->where('status', 'diverifikasi')->sum('nominal'),
            'pinjaman' => $pinjaman,
            'angsuran' => $angsuran,
        ]);
    }
}
