<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('angsuran', function (Blueprint $table) {
            $table->decimal('pokok', 15, 2)->default(0)->after('jumlah_tagihan');
            $table->decimal('bunga', 15, 2)->default(0)->after('pokok');
        });

        // Isi data lama: bunga flat dibagi rata per bulan, cicilan terakhir menyerap selisih pembulatan
        // (sama seperti Pinjaman::hitungJadwal). Pokok = tagihan - bunga.
        $pinjamanList = DB::table('pinjaman')
            ->whereNotNull('jumlah_disetujui')
            ->whereExists(fn ($q) => $q->select(DB::raw(1))->from('angsuran')->whereColumn('angsuran.pinjaman_id', 'pinjaman.id'))
            ->get();

        foreach ($pinjamanList as $p) {
            $rows = DB::table('angsuran')->where('pinjaman_id', $p->id)->orderBy('angsuran_ke')->get();
            $n = $rows->count();
            $totalBunga = round((float) $p->jumlah_disetujui * ((float) $p->bunga_persen / 100) * $n, 2);
            $perBulan = round($totalBunga / $n, 2);

            foreach ($rows as $i => $row) {
                $bunga = $i === $n - 1 ? round($totalBunga - $perBulan * ($n - 1), 2) : $perBulan;
                $bunga = min($bunga, (float) $row->jumlah_tagihan);
                DB::table('angsuran')->where('id', $row->id)->update([
                    'bunga' => $bunga,
                    'pokok' => round((float) $row->jumlah_tagihan - $bunga, 2),
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('angsuran', function (Blueprint $table) {
            $table->dropColumn(['pokok', 'bunga']);
        });
    }
};
