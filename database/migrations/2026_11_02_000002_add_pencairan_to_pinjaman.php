<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pinjaman', function (Blueprint $table) {
            $table->date('tanggal_pencairan')->nullable()->after('tanggal_disetujui');
            $table->foreignId('dicairkan_oleh')
                ->nullable()
                ->after('diajukan_oleh')
                ->constrained('users')
                ->nullOnDelete();
        });

        // Data lama: pinjaman "disetujui" yang sudah punya jadwal angsuran dianggap sudah dicairkan.
        DB::table('pinjaman')
            ->where('status', 'disetujui')
            ->whereExists(function ($q) {
                $q->select(DB::raw(1))->from('angsuran')->whereColumn('angsuran.pinjaman_id', 'pinjaman.id');
            })
            ->update(['status' => 'dicairkan', 'tanggal_pencairan' => DB::raw('tanggal_disetujui')]);
    }

    public function down(): void
    {
        DB::table('pinjaman')->where('status', 'dicairkan')->update(['status' => 'disetujui']);

        Schema::table('pinjaman', function (Blueprint $table) {
            $table->dropConstrainedForeignId('dicairkan_oleh');
            $table->dropColumn('tanggal_pencairan');
        });
    }
};
