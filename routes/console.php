<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// DB-03: Fallback Laravel Scheduler jika Event Scheduler MariaDB tidak aktif
Schedule::call(function () {
    $terdampak = DB::update("
        UPDATE jadwal_shift js
        LEFT JOIN absensi a ON js.jadwal_id = a.jadwal_id
        SET js.status_kehadiran = 'ALPHA'
        WHERE js.status_kehadiran = 'TERJADWAL'
          AND a.absensi_id IS NULL
          AND js.waktu_selesai_rencana < NOW()
    ");

    if ($terdampak > 0) {
        DB::table('log_aktivitas_hris')->insert([
            'tahun_log' => (int) now()->year,
            'waktu_log' => now()->format('Y-m-d H:i:s'),
            'nama_tabel' => 'jadwal_shift',
            'aksi' => 'EVENT_ALPHA',
            'record_id' => 'SCHEDULER',
            'user_db' => 'LARAVEL_SCHEDULER',
            'keterangan' => "Otomatis menandai {$terdampak} jadwal shift tanpa absensi sebagai ALPHA.",
        ]);
    }
})->everyFifteenMinutes()->name('tandai-alpha-otomatis');
