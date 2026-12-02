<?php

namespace App\Services;

use App\Models\Angsuran;
use App\Models\PembayaranAngsuran;
use App\Models\Pinjaman;
use App\Models\Simpanan;

/**
 * Isi pesan WhatsApp untuk setiap kejadian di KoperasiKu.
 */
class NotifikasiKoperasi
{
    public function __construct(private WhatsAppService $wa)
    {
    }

    private function rp($n): string
    {
        return 'Rp '.number_format((float) $n, 0, ',', '.');
    }

    private function tanggal($tgl): string
    {
        return $tgl ? $tgl->format('d-m-Y') : '-';
    }

    private function kirimKeAnggota(?object $anggota, string $isi): bool
    {
        if (! $anggota) {
            return false;
        }

        $pesan = "Halo {$anggota->nama},\n\n".$isi."\n\n_KoperasiKu_";

        return $this->wa->kirim($anggota->no_hp, $pesan);
    }

    /** Ke pengurus/admin (nomor di .env: WHATSAPP_ADMIN_NUMBER) saat ada pengajuan baru. */
    public function pengajuanBaru(Pinjaman $p): bool
    {
        $nomor = config('services.whatsapp.admin_number');
        if (blank($nomor)) {
            return false;
        }

        $p->loadMissing('anggota');

        return $this->wa->kirim($nomor,
            "*Pengajuan pinjaman baru*\n\n"
            ."Anggota : {$p->anggota?->nama}\n"
            ."Jumlah  : {$this->rp($p->jumlah_pengajuan)}\n"
            ."Tenor   : {$p->tenor_bulan} bulan\n\n"
            .'Silakan tinjau di aplikasi KoperasiKu.');
    }

    public function pinjamanDisetujui(Pinjaman $p): bool
    {
        $p->loadMissing('anggota');

        return $this->kirimKeAnggota($p->anggota,
            "Pengajuan pinjaman Anda (#{$p->id}) telah *DISETUJUI*.\n\n"
            ."Diajukan  : {$this->rp($p->jumlah_pengajuan)}\n"
            ."Disetujui : {$this->rp($p->jumlah_disetujui)}\n"
            ."Tenor     : {$p->tenor_bulan} bulan (bunga {$p->bunga_persen}% per bulan)\n\n"
            .'Dana akan segera dicairkan oleh pengurus.');
    }

    public function pinjamanDitolak(Pinjaman $p): bool
    {
        $p->loadMissing('anggota');

        return $this->kirimKeAnggota($p->anggota,
            "Mohon maaf, pengajuan pinjaman Anda (#{$p->id}) sebesar {$this->rp($p->jumlah_pengajuan)} *belum dapat disetujui*.\n"
            .($p->catatan ? "Catatan: {$p->catatan}\n" : '')
            ."\nSilakan hubungi pengurus untuk informasi lebih lanjut.");
    }

    public function pinjamanDicairkan(Pinjaman $p): bool
    {
        $p->loadMissing(['anggota', 'angsuran']);
        $pertama = $p->angsuran->first();

        return $this->kirimKeAnggota($p->anggota,
            "Dana pinjaman Anda (#{$p->id}) sebesar {$this->rp($p->jumlah_disetujui)} telah *DICAIRKAN* pada {$this->tanggal($p->tanggal_pencairan)}.\n\n"
            .($pertama
                ? "Angsuran pertama : {$this->rp($pertama->jumlah_tagihan)}\nJatuh tempo      : {$this->tanggal($pertama->jatuh_tempo)}\nJumlah angsuran  : {$p->angsuran->count()}x\n\n"
                : '')
            .'Mohon bayar tepat waktu. Terima kasih.');
    }

    public function pembayaranAngsuran(Angsuran $a, ?PembayaranAngsuran $bayar = null): bool
    {
        $a->loadMissing('pinjaman.anggota');
        $p = $a->pinjaman;

        $sisaKali = $p->angsuran()->where('status', '!=', Angsuran::STATUS_LUNAS)->count();
        $lunas = $sisaKali === 0;

        return $this->kirimKeAnggota($p->anggota,
            "Pembayaran angsuran ke-{$a->angsuran_ke} pinjaman #{$p->id} sebesar {$this->rp($a->jumlah_bayar)} telah *DITERIMA* ({$this->tanggal($a->tanggal_bayar)}).\n"
            .($bayar?->kode_pembayaran ? "No. kwitansi: {$bayar->kode_pembayaran}\n" : '')
            .($lunas
                ? "\nSelamat, pinjaman Anda telah *LUNAS*. Terima kasih!"
                : "\nSisa angsuran: {$sisaKali}x lagi. Terima kasih."));
    }

    public function simpananDiverifikasi(Simpanan $s): bool
    {
        $s->loadMissing('anggota');

        return $this->kirimKeAnggota($s->anggota,
            'Simpanan '.$s->jenis." Anda sebesar {$this->rp($s->nominal)} (tanggal {$this->tanggal($s->tanggal_transaksi)}) telah *DIVERIFIKASI*.\n\n"
            .'Terima kasih telah menabung di koperasi.');
    }

    /** Pengingat jatuh tempo. $selisihHari: positif = belum jatuh tempo, 0 = hari ini, negatif = terlambat. */
    public function pengingatAngsuran(Angsuran $a, int $selisihHari): bool
    {
        $a->loadMissing('pinjaman.anggota');
        $p = $a->pinjaman;

        $kapan = match (true) {
            $selisihHari > 0 => "akan jatuh tempo dalam *{$selisihHari} hari* ({$this->tanggal($a->jatuh_tempo)})",
            $selisihHari === 0 => "*jatuh tempo hari ini* ({$this->tanggal($a->jatuh_tempo)})",
            default => '*TERLAMBAT '.abs($selisihHari)." hari* (jatuh tempo {$this->tanggal($a->jatuh_tempo)})",
        };

        return $this->kirimKeAnggota($p->anggota,
            "Pengingat: angsuran ke-{$a->angsuran_ke} pinjaman #{$p->id} {$kapan}.\n\n"
            ."Tagihan: {$this->rp($a->jumlah_tagihan)}\n\n"
            .'Mohon segera lakukan pembayaran ke pengurus koperasi.');
    }
}
