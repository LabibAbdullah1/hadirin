<?php

namespace App\Console\Commands;

use App\Models\JadwalShift;
use App\Models\MasterHariLibur;
use App\Models\PolaJadwalKaryawan;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Console\Command;

class GenerateJadwalMingguan extends Command
{
    protected $signature = 'jadwal:generate-mingguan {--weeks=2 : Jumlah pekan ke depan yang akan diisi}';

    protected $description = 'Generate jadwal_shift otomatis dari tabel pola_jadwal_karyawan';

    public function handle(): int
    {
        $weeks = max(1, (int) $this->option('weeks'));
        $start = Carbon::today()->startOfWeek();
        $end = $start->copy()->addWeeks($weeks)->subDay();

        $polas = PolaJadwalKaryawan::with('shift')
            ->whereNotNull('shift_id')
            ->get()
            ->groupBy('karyawan_id');

        $hariLibur = MasterHariLibur::whereBetween('tanggal', [$start->toDateString(), $end->toDateString()])
            ->pluck('tanggal')
            ->map(fn ($d) => Carbon::parse($d)->toDateString())
            ->all();

        $created = 0;

        foreach ($polas as $karyawanId => $items) {
            $byDay = $items->keyBy('hari_iso');

            foreach (CarbonPeriod::create($start, $end) as $date) {
                if (in_array($date->toDateString(), $hariLibur, true)) {
                    continue;
                }

                $pola = $byDay->get($date->dayOfWeekIso);
                if (! $pola || ! $pola->shift) {
                    continue;
                }

                $exists = JadwalShift::where('karyawan_id', $karyawanId)
                    ->whereDate('tanggal_kerja', $date->toDateString())
                    ->exists();

                if ($exists) {
                    continue;
                }

                $mulai = Carbon::parse($date->toDateString() . ' ' . $pola->shift->jam_masuk);
                $selesai = Carbon::parse($date->toDateString() . ' ' . $pola->shift->jam_pulang);
                if ($pola->shift->lintas_hari) {
                    $selesai->addDay();
                }

                JadwalShift::create([
                    'karyawan_id' => $karyawanId,
                    'shift_id' => $pola->shift_id,
                    'tanggal_kerja' => $date->toDateString(),
                    'waktu_mulai_rencana' => $mulai,
                    'waktu_selesai_rencana' => $selesai,
                    'status_kehadiran' => 'TERJADWAL',
                ]);
                $created++;
            }
        }

        $this->info("Selesai: {$created} jadwal_shift baru dibuat untuk {$start->toDateString()} s.d. {$end->toDateString()}.");

        return self::SUCCESS;
    }
}
