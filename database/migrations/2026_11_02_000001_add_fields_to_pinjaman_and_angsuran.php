<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pinjaman', function (Blueprint $table) {
            $table->text('keperluan')->nullable()->after('tenor_bulan');
            $table->date('tanggal_disetujui')->nullable()->after('status');
            $table->text('catatan')->nullable()->after('tanggal_disetujui');
            $table->foreignId('diajukan_oleh')
                ->nullable()
                ->after('approved_by')
                ->constrained('users')
                ->nullOnDelete();
        });

        Schema::table('angsuran', function (Blueprint $table) {
            $table->foreignId('dibayar_oleh')
                ->nullable()
                ->after('status')
                ->constrained('users')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('angsuran', function (Blueprint $table) {
            $table->dropConstrainedForeignId('dibayar_oleh');
        });

        Schema::table('pinjaman', function (Blueprint $table) {
            $table->dropConstrainedForeignId('diajukan_oleh');
            $table->dropColumn(['keperluan', 'tanggal_disetujui', 'catatan']);
        });
    }
};
