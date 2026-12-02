<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Pinjaman extends Model
{
    public const STATUS_DIAJUKAN = 'diajukan';
    public const STATUS_DISETUJUI = 'disetujui';   // disetujui, menunggu pencairan
    public const STATUS_DICAIRKAN = 'dicairkan';   // dana sudah cair, angsuran berjalan
    public const STATUS_DITOLAK = 'ditolak';
    public const STATUS_LUNAS = 'lunas';

    protected $table = 'pinjaman';

    // Kolom status, jumlah_disetujui, approved_by sengaja tidak mass-assignable.
    protected $fillable = [
        'anggota_id', 'jumlah_pengajuan', 'bunga_persen', 'tenor_bulan', 'keperluan',
    ];

    protected function casts(): array
    {
        return [
            'jumlah_pengajuan' => 'decimal:2',
            'jumlah_disetujui' => 'decimal:2',
            'bunga_persen' => 'decimal:2',
            'tanggal_disetujui' => 'date',
            'tanggal_pencairan' => 'date',
        ];
    }

    public function anggota(): BelongsTo
    {
        return $this->belongsTo(Anggota::class);
    }

    public function angsuran(): HasMany
    {
        return $this->hasMany(Angsuran::class)->orderBy('angsuran_ke');
    }

    public function penyetuju(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function pencair(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dicairkan_oleh');
    }

    public function pengaju(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diajukan_oleh');
    }

    /**
     * Bunga flat per bulan: total bunga = pokok x bunga% x tenor.
     * Mengembalikan jadwal angsuran (cicilan terakhir menyerap selisih pembulatan).
     */
    public static function hitungJadwal(float $pokok, float $bungaPersen, int $tenor): array
    {
        $totalBunga = round($pokok * ($bungaPersen / 100) * $tenor, 2);
        $totalTagihan = round($pokok + $totalBunga, 2);
        $perBulan = round($totalTagihan / $tenor, 2);

        $jadwal = array_fill(0, $tenor, $perBulan);
        $jadwal[$tenor - 1] = round($totalTagihan - $perBulan * ($tenor - 1), 2);

        // Rincian bunga & pokok per cicilan (bunga dibagi rata, cicilan terakhir menyerap selisih).
        $bungaPerBulan = round($totalBunga / $tenor, 2);
        $jadwalBunga = array_fill(0, $tenor, $bungaPerBulan);
        $jadwalBunga[$tenor - 1] = round($totalBunga - $bungaPerBulan * ($tenor - 1), 2);
        $jadwalPokok = array_map(fn ($tagihan, $bunga) => round($tagihan - $bunga, 2), $jadwal, $jadwalBunga);

        return [
            'total_bunga' => $totalBunga,
            'total_tagihan' => $totalTagihan,
            'jadwal' => $jadwal,
            'jadwal_bunga' => $jadwalBunga,
            'jadwal_pokok' => $jadwalPokok,
        ];
    }

    public function totalTagihan(): float
    {
        return (float) $this->angsuran->sum('jumlah_tagihan');
    }

    public function totalDibayar(): float
    {
        return (float) $this->angsuran->sum('jumlah_bayar');
    }

    public function sisaTagihan(): float
    {
        return max(0, $this->totalTagihan() - $this->totalDibayar());
    }

    public function badgeClass(): string
    {
        return match ($this->status) {
            self::STATUS_DISETUJUI => 'bg-info text-dark',
            self::STATUS_DICAIRKAN => 'bg-primary',
            self::STATUS_DITOLAK => 'bg-danger',
            self::STATUS_LUNAS => 'bg-success',
            default => 'bg-warning text-dark',
        };
    }
}
