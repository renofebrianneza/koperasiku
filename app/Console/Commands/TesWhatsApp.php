<?php

namespace App\Console\Commands;

use App\Services\WhatsAppService;
use Illuminate\Console\Command;

class TesWhatsApp extends Command
{
    protected $signature = 'koperasi:tes-wa {nomor : Nomor tujuan, mis. 081234567890}';

    protected $description = 'Kirim pesan percobaan WhatsApp untuk memastikan konfigurasi benar';

    public function handle(WhatsAppService $wa): int
    {
        if (! WhatsAppService::normalisasiNomor($this->argument('nomor'))) {
            $this->error('Nomor tidak valid. Contoh: 081234567890');

            return self::FAILURE;
        }

        if (! $wa->aktif()) {
            $this->warn('WHATSAPP_ENABLED=false atau WHATSAPP_TOKEN kosong. Pesan hanya dicatat di log.');
        }

        $ok = $wa->kirim($this->argument('nomor'), "Tes notifikasi KoperasiKu.\nJika pesan ini sampai, WhatsApp sudah terhubung.");

        $ok ? $this->info('Pesan diterima gateway. Cek WhatsApp Anda.') : $this->error('Pesan tidak terkirim. Lihat storage/logs/laravel.log.');

        return $ok ? self::SUCCESS : self::FAILURE;
    }
}
