<?php

namespace App\Http\Controllers;

use App\Services\NotifikasiKoperasi;
use Throwable;

abstract class Controller
{
    /**
     * Jalankan pengiriman notifikasi WhatsApp SETELAH respons dikirim ke browser,
     * sehingga halaman tidak menunggu gateway dan kegagalan WA tidak mengganggu transaksi.
     *
     * Contoh: $this->notifikasi(fn ($n) => $n->pinjamanDisetujui($pinjaman));
     */
    protected function notifikasi(callable $aksi): void
    {
        app()->terminating(function () use ($aksi) {
            try {
                $aksi(app(NotifikasiKoperasi::class));
            } catch (Throwable $e) {
                report($e);
            }
        });
    }
}
