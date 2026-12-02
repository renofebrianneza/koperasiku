<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pembayaran_angsuran', function (Blueprint $table) {
            $table->id();
            $table->foreignId('angsuran_id')->constrained('angsuran')->cascadeOnDelete();
            $table->string('kode_pembayaran')->unique();
            $table->dateTime('tanggal_bayar');
            $table->decimal('jumlah_bayar', 15, 2);
            $table->decimal('pokok_dibayar', 15, 2)->default(0);
            $table->decimal('bunga_dibayar', 15, 2)->default(0);
            $table->foreignId('dibayar_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->string('keterangan')->nullable();
            $table->timestamps();
        });

        // Rekonsiliasi data lama: angsuran yang sudah lunas dibuatkan transaksi,
        // dengan aturan alokasi bunga terlebih dahulu, sisanya ke pokok.
        $lunas = DB::table('angsuran')->where('status', 'lunas')->where('jumlah_bayar', '>', 0)->get();

        foreach ($lunas as $a) {
            $bayar = (int) round((float) $a->jumlah_bayar * 100);
            $bunga = min($bayar, (int) round((float) $a->bunga * 100));

            DB::table('pembayaran_angsuran')->insert([
                'angsuran_id' => $a->id,
                'kode_pembayaran' => 'BYR-'.strtoupper((string) Str::uuid()),
                'tanggal_bayar' => $a->tanggal_bayar ?? $a->updated_at ?? now(),
                'jumlah_bayar' => $bayar / 100,
                'pokok_dibayar' => ($bayar - $bunga) / 100,
                'bunga_dibayar' => $bunga / 100,
                'dibayar_oleh' => $a->dibayar_oleh,
                'keterangan' => 'Migrasi data pembayaran lama',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('pembayaran_angsuran');
    }
};
