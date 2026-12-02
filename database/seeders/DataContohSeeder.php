<?php

namespace Database\Seeders;

use App\Models\Anggota;
use App\Models\Angsuran;
use App\Models\Pinjaman;
use App\Models\Simpanan;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Data contoh untuk demo. Aman dijalankan berulang kali (tidak menggandakan data).
 * Jalankan: php artisan db:seed --class=DataContohSeeder
 */
class DataContohSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::where('role', 'admin')->first();
        $pengurus = User::where('role', 'pengurus')->first() ?? $admin;
        $bendahara = $pengurus; // peran bendahara kini dijalankan pengurus

        $daftar = [
            // no, nik, nama, jk, tempat lahir, tgl lahir, alamat, hp, email
            ['A-001', '3171010101900001', 'Ani Lestari',     'P', 'Jakarta', '1990-01-01', 'Jl. Melati No. 12, Jakarta Selatan', '081234567001', 'anggota@koperasiku.test'],
            ['A-002', '3171020202850002', 'Budi Santoso',    'L', 'Bandung', '1985-02-02', 'Jl. Kenanga No. 5, Jakarta Timur',    '081234567002', 'budi.santoso@example.test'],
            ['A-003', '3171030303920003', 'Citra Dewi',      'P', 'Bogor',   '1992-03-03', 'Jl. Anggrek No. 8, Depok',            '081234567003', 'citra.dewi@example.test'],
            ['A-004', '3171040404880004', 'Dedi Kurniawan',  'L', 'Bekasi',  '1988-04-04', 'Jl. Mawar No. 21, Bekasi',            '081234567004', 'dedi.k@example.test'],
            ['A-005', '3171050505950005', 'Eka Putri',       'P', 'Tangerang','1995-05-05', 'Jl. Dahlia No. 3, Tangerang',        '081234567005', 'eka.putri@example.test'],
            ['A-006', '3171060606800006', 'Fajar Nugroho',   'L', 'Surabaya','1980-06-06', 'Jl. Flamboyan No. 17, Jakarta Barat', '081234567006', 'fajar.n@example.test'],
            ['A-007', '3171070707910007', 'Gita Permata',    'P', 'Semarang','1991-07-07', 'Jl. Cempaka No. 9, Jakarta Utara',    '081234567007', 'gita.permata@example.test'],
            ['A-008', '3171080808830008', 'Hendra Wijaya',   'L', 'Medan',   '1983-08-08', 'Jl. Teratai No. 30, Depok',           '081234567008', 'hendra.w@example.test'],
        ];

        $anggota = [];
        foreach ($daftar as $i => [$no, $nik, $nama, $jk, $tempat, $lahir, $alamat, $hp, $email]) {
            $anggota[$no] = Anggota::firstOrCreate(
                ['no_anggota' => $no],
                [
                    'nik' => $nik, 'nama' => $nama, 'jenis_kelamin' => $jk,
                    'tempat_lahir' => $tempat, 'tanggal_lahir' => $lahir,
                    'alamat' => $alamat, 'no_hp' => $hp, 'email' => $email,
                    'tanggal_bergabung' => now()->subMonths(12 - $i)->toDateString(),
                    'status' => $no === 'A-008' ? 'nonaktif' : 'aktif',
                ]
            );
        }

        $this->seedSimpanan($anggota, $bendahara);
        $this->seedPinjaman($anggota, $pengurus, $bendahara);
    }

    private function seedSimpanan(array $anggota, ?User $bendahara): void
    {
        foreach ($anggota as $no => $a) {
            if ($a->simpanan()->exists()) {
                continue;
            }

            // Simpanan pokok sekali saat bergabung
            $this->simpan($a, 'pokok', 100000, $a->tanggal_bergabung->copy()->setTime(9, 0), 'diverifikasi', $bendahara);

            // Simpanan wajib 3 bulan terakhir
            for ($m = 3; $m >= 1; $m--) {
                $this->simpan($a, 'wajib', 50000, now()->subMonths($m)->startOfMonth()->addDays(4)->setTime(10, 0), 'diverifikasi', $bendahara);
            }

            // Simpanan sukarela untuk sebagian anggota; satu masih menunggu verifikasi
            if (in_array($no, ['A-001', 'A-003', 'A-005'], true)) {
                $this->simpan($a, 'sukarela', 250000, now()->subDays(20)->setTime(13, 30), 'diverifikasi', $bendahara);
            }
            if ($no === 'A-002') {
                $this->simpan($a, 'sukarela', 150000, now()->subDays(2)->setTime(11, 0), 'menunggu', null);
            }
        }
    }

    private function simpan(Anggota $a, string $jenis, int $nominal, $tanggal, string $status, ?User $verifikator): void
    {
        $s = new Simpanan([
            'anggota_id' => $a->id, 'jenis' => $jenis, 'nominal' => $nominal,
            'tanggal_transaksi' => $tanggal, 'status' => $status,
        ]);
        $s->dibuat_oleh = $verifikator?->id;
        $s->diverifikasi_oleh = $status === 'diverifikasi' ? $verifikator?->id : null;
        $s->save();
    }

    private function seedPinjaman(array $anggota, ?User $pengurus, ?User $bendahara): void
    {
        // [no anggota, pokok, bunga %/bln, tenor, status, jumlah angsuran yang sudah dibayar, bulan lalu disetujui/dicairkan, keperluan]
        $data = [
            ['A-001', 3000000, 1.5, 6,  'dicairkan', 2, 2, 'Modal usaha warung'],
            ['A-002', 5000000, 1.0, 10, 'dicairkan', 0, 1, 'Biaya renovasi rumah'],
            ['A-003', 2000000, 1.5, 4,  'lunas',     4, 5, 'Biaya sekolah anak'],
            ['A-004', 4000000, 1.0, 12, 'diajukan',  0, 0, 'Beli peralatan kerja'],
            ['A-005', 1500000, 2.0, 3,  'ditolak',   0, 0, 'Konsumtif'],
            ['A-006', 2500000, 1.0, 5,  'disetujui', 0, 0, 'Modal dagang (menunggu pencairan)'],
        ];

        foreach ($data as [$no, $pokok, $bunga, $tenor, $status, $dibayar, $bulanLalu, $keperluan]) {
            $a = $anggota[$no];
            if ($a->pinjaman()->exists()) {
                continue;
            }

            $p = new Pinjaman([
                'anggota_id' => $a->id, 'jumlah_pengajuan' => $pokok,
                'bunga_persen' => $bunga, 'tenor_bulan' => $tenor, 'keperluan' => $keperluan,
            ]);
            $p->status = $status;
            $p->diajukan_oleh = $pengurus?->id;
            $tglSetuju = now()->subMonths($bulanLalu)->startOfDay();

            if (in_array($status, ['disetujui', 'dicairkan', 'lunas'], true)) {
                $p->jumlah_disetujui = $pokok;
                $p->approved_by = $pengurus?->id;
                $p->tanggal_disetujui = $tglSetuju->toDateString();
            }
            if (in_array($status, ['dicairkan', 'lunas'], true)) {
                $p->tanggal_pencairan = $tglSetuju->toDateString();
                $p->dicairkan_oleh = $bendahara?->id;
            }
            if ($status === 'ditolak') {
                $p->approved_by = $pengurus?->id;
                $p->catatan = 'Keperluan tidak sesuai ketentuan koperasi.';
            }
            $p->created_at = $p->updated_at = $tglSetuju->copy()->subDays(2);
            $p->save();

            if (! in_array($status, ['dicairkan', 'lunas'], true)) {
                continue;
            }

            $hitung = Pinjaman::hitungJadwal((float) $pokok, (float) $bunga, $tenor);
            foreach ($hitung['jadwal'] as $i => $tagihan) {
                $jatuhTempo = $tglSetuju->copy()->addMonthsNoOverflow($i + 1);
                $lunas = $i < $dibayar;

                $ang = new Angsuran([
                    'pinjaman_id' => $p->id,
                    'angsuran_ke' => $i + 1,
                    'jatuh_tempo' => $jatuhTempo->toDateString(),
                    'jumlah_tagihan' => $tagihan,
                    'pokok' => $hitung['jadwal_pokok'][$i],
                    'bunga' => $hitung['jadwal_bunga'][$i],
                    'jumlah_bayar' => $lunas ? $tagihan : 0,
                    'tanggal_bayar' => $lunas ? $jatuhTempo->copy()->subDays(2)->setTime(10, 0) : null,
                    'status' => $lunas ? Angsuran::STATUS_LUNAS : Angsuran::STATUS_BELUM,
                ]);
                $ang->dibayar_oleh = $lunas ? $bendahara?->id : null;
                $ang->save();

                if ($lunas) {
                    $ang->catatPembayaran((float) $tagihan, $ang->tanggal_bayar, $bendahara?->id);
                }
            }
        }
    }
}
