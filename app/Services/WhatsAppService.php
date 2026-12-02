<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Pengirim pesan WhatsApp lewat gateway HTTP (bawaan: Fonnte, https://fonnte.com).
 *
 * - WHATSAPP_ENABLED=false  -> pesan hanya dicatat di storage/logs/laravel.log (aman untuk development).
 * - Kegagalan kirim TIDAK pernah melempar error, supaya transaksi koperasi tetap berjalan.
 */
class WhatsAppService
{
    /** Ubah 0812..., +62812..., 62812..., 812... menjadi 62812... ; null bila tidak valid. */
    public static function normalisasiNomor(?string $nomor): ?string
    {
        $digit = preg_replace('/\D+/', '', (string) $nomor);

        if ($digit === '') {
            return null;
        }

        if (str_starts_with($digit, '0')) {
            $digit = '62'.substr($digit, 1);
        } elseif (str_starts_with($digit, '8')) {
            $digit = '62'.$digit;
        }

        // Nomor seluler Indonesia: 62 + 8xx, total 10-15 digit.
        if (! preg_match('/^628\d{7,12}$/', $digit)) {
            return null;
        }

        return $digit;
    }

    public function aktif(): bool
    {
        return (bool) config('services.whatsapp.enabled')
            && filled(config('services.whatsapp.token'));
    }

    /** Kirim satu pesan. Mengembalikan true bila gateway menerima pesan. */
    public function kirim(?string $nomor, string $pesan): bool
    {
        $target = self::normalisasiNomor($nomor);

        if (! $target) {
            Log::warning('[WA] Nomor tidak valid, pesan dilewati.', ['nomor' => $nomor]);

            return false;
        }

        if (! $this->aktif()) {
            Log::info('[WA - mode log, tidak dikirim] ke '.$target."\n".$pesan);

            return false;
        }

        try {
            $respons = Http::withHeaders(['Authorization' => config('services.whatsapp.token')])
                ->asForm()
                ->timeout(10)
                ->post(config('services.whatsapp.url'), [
                    'target' => $target,
                    'message' => $pesan,
                    'countryCode' => '62',
                ]);

            // Fonnte membalas JSON {"status": true|false, "reason": "..."}
            $berhasil = $respons->successful() && $respons->json('status') === true;

            if (! $berhasil) {
                Log::warning('[WA] Gateway menolak pesan.', [
                    'target' => $target,
                    'http' => $respons->status(),
                    'balasan' => $respons->json() ?? $respons->body(),
                ]);
            }

            return $berhasil;
        } catch (Throwable $e) {
            Log::error('[WA] Gagal menghubungi gateway: '.$e->getMessage(), ['target' => $target]);

            return false;
        }
    }
}
