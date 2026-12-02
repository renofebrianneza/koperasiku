<?php

namespace App\Console\Commands;

use App\Models\Angsuran;
use App\Models\Pinjaman;
use App\Services\NotifikasiKoperasi;
use App\Services\WhatsAppService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

class KirimPengingatAngsuran extends Command
{
    protected $signature = 'koperasi:ingatkan-angsuran
                            {--hari=3 : Kirim pengingat H-sekian sebelum jatuh tempo}';

    protected $description = 'Kirim pengingat angsuran lewat WhatsApp (H-3, hari H, dan 1 hari setelah jatuh tempo)';

    public function handle(NotifikasiKoperasi $notifikasi): int
    {
        $hari = max(1, (int) $this->option('hari'));

        // Selisih hari jatuh tempo terhadap hari ini: H-n, hari H, dan terlambat 1 hari.
        $selisih = [$hari, 0, -1];
        $tanggalTarget = collect($selisih)->mapWithKeys(fn ($d) => [today()->addDays($d)->toDateString() => $d]);

        $angsuran = Angsuran::with('pinjaman.anggota')
            ->where('status', '!=', Angsuran::STATUS_LUNAS)
            ->where(function ($q) use ($tanggalTarget) {
                foreach ($tanggalTarget->keys() as $tgl) {
                    $q->orWhereDate('jatuh_tempo', $tgl);
                }
            })
            ->whereHas('pinjaman', fn ($q) => $q->where('status', Pinjaman::STATUS_DICAIRKAN))
            ->get();

        $terkirim = 0;

        foreach ($angsuran as $a) {
            $d = $tanggalTarget[$a->jatuh_tempo->toDateString()];

            // Cegah pesan ganda bila perintah dijalankan lebih dari sekali dalam sehari.
            if (! Cache::add("wa-ingat:{$a->id}:".today()->toDateString(), 1, now()->addDay())) {
                continue;
            }

            if ($notifikasi->pengingatAngsuran($a, $d)) {
                $terkirim++;
            }
        }

        $this->info("Angsuran diproses: {$angsuran->count()}, pesan WhatsApp terkirim: {$terkirim}.");
        if (! app(WhatsAppService::class)->aktif()) {
            $this->warn('WHATSAPP_ENABLED belum aktif / token kosong: pesan hanya ditulis ke storage/logs/laravel.log.');
        }

        return self::SUCCESS;
    }
}
