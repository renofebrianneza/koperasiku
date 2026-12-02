<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Angsuran extends Model
{
    public const STATUS_BELUM = 'belum_bayar';
    public const STATUS_LUNAS = 'lunas';

    protected $table = 'angsuran';

    protected $fillable = [
        'pinjaman_id', 'angsuran_ke', 'jatuh_tempo',
        'jumlah_tagihan', 'pokok', 'bunga', 'jumlah_bayar', 'tanggal_bayar', 'status',
    ];

    protected function casts(): array
    {
        return [
            'jatuh_tempo' => 'date',
            'tanggal_bayar' => 'datetime',
            'jumlah_tagihan' => 'decimal:2',
            'pokok' => 'decimal:2',
            'bunga' => 'decimal:2',
            'jumlah_bayar' => 'decimal:2',
        ];
    }

    public function pinjaman(): BelongsTo
    {
        return $this->belongsTo(Pinjaman::class);
    }

    public function pembayar(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dibayar_oleh');
    }

    public function pembayaran(): HasMany
    {
        return $this->hasMany(PembayaranAngsuran::class)->orderBy('tanggal_bayar')->orderBy('id');
    }

    public function sisaTagihan(): float
    {
        return max(0, (float) $this->jumlah_tagihan - (float) $this->jumlah_bayar);
    }

    /**
     * Simpan satu transaksi pembayaran dengan alokasi bunga terlebih dahulu.
     * Alokasi memperhitungkan pembayaran sebelumnya (memakai sisa bunga, bukan seluruh bunga).
     * Hitungan memakai sen (integer) agar tidak ada selisih pembulatan.
     */
    public function catatPembayaran(float $jumlah, $tanggal, ?int $petugasId, ?string $keterangan = null, ?string $kode = null): PembayaranAngsuran
    {
        $bayar = (int) round($jumlah * 100);
        $bungaTagihan = (int) round((float) $this->bunga * 100);
        $bungaSudahDibayar = (int) round((float) $this->pembayaran()->sum('bunga_dibayar') * 100);

        $sisaBunga = max(0, $bungaTagihan - $bungaSudahDibayar);
        $bungaDibayar = min($bayar, $sisaBunga);
        $pokokDibayar = $bayar - $bungaDibayar;

        return $this->pembayaran()->create([
            'kode_pembayaran' => $kode ?? 'BYR-'.strtoupper((string) Str::uuid()),
            'tanggal_bayar' => $tanggal,
            'jumlah_bayar' => $bayar / 100,
            'pokok_dibayar' => $pokokDibayar / 100,
            'bunga_dibayar' => $bungaDibayar / 100,
            'dibayar_oleh' => $petugasId,
            'keterangan' => $keterangan,
        ]);
    }

    /**
     * Samakan riwayat transaksi dengan status angsuran (dipakai saat admin/bendahara mengedit angsuran).
     * Nomor kwitansi dipertahankan bila hanya ada satu transaksi.
     */
    public function sinkronPembayaran(?int $petugasId): void
    {
        if ($this->status !== self::STATUS_LUNAS) {
            $this->pembayaran()->delete();

            return;
        }

        $target = (int) round((float) $this->jumlah_bayar * 100);
        $total = (int) round((float) $this->pembayaran()->sum('jumlah_bayar') * 100);

        if ($total === $target && $this->pembayaran()->exists()) {
            return;
        }

        $kodeLama = $this->pembayaran()->count() === 1 ? $this->pembayaran()->value('kode_pembayaran') : null;
        $this->pembayaran()->delete();

        if ($target > 0) {
            $this->catatPembayaran(
                $target / 100,
                $this->tanggal_bayar ?? now(),
                $this->dibayar_oleh ?? $petugasId,
                'Disesuaikan lewat edit angsuran',
                $kodeLama
            );
        }
    }

    public function terlambat(): bool
    {
        return $this->status !== self::STATUS_LUNAS
            && $this->jatuh_tempo->isBefore(today());
    }
}
