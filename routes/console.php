<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Pengingat angsuran lewat WhatsApp, setiap hari pukul 08:00 WIB.
Schedule::command('koperasi:ingatkan-angsuran')
    ->dailyAt('08:00')
    ->timezone('Asia/Jakarta');
