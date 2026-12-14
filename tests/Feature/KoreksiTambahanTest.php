<?php

namespace Tests\Feature;

use App\Mail\SlipGajiMail;
use App\Models\JadwalShift;
use App\Models\MasterShift;
use App\Models\PenggunaSistem;
use App\Models\PolaJadwalKaryawan;
use App\Models\SlipGaji;
use Carbon\Carbon;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class KoreksiTambahanTest extends TestCase
{
    public function test_hr_can_crud_master_shift_and_db_protects_referenced_shift(): void
    {
        $hrAdmin = PenggunaSistem::where('username', 'hr_admin')->firstOrFail();

        // Buat shift baru
        $this->actingAs($hrAdmin)->post('/master/shift', [
            'kode_shift' => 'SHIFT-UJI',
            'nama_shift' => 'Shift Uji Sementara',
            'jam_masuk' => '07:00',
            'jam_pulang' => '15:00',
            'lintas_hari' => '0',
            'tunjangan_shift' => 10000,
        ])->assertSessionHas('success');

        $shift = MasterShift::where('kode_shift', 'SHIFT-UJI')->firstOrFail();

        // Update shift
        $this->actingAs($hrAdmin)->put("/master/shift/{$shift->shift_id}", [
            'kode_shift' => 'SHIFT-UJI',
            'nama_shift' => 'Shift Uji Diperbarui',
            'jam_masuk' => '07:30',
            'jam_pulang' => '15:30',
            'lintas_hari' => '0',
            'tunjangan_shift' => 12500,
        ])->assertSessionHas('success');

        $shift->refresh();
        $this->assertSame('Shift Uji Diperbarui', $shift->nama_shift);

        // Hapus shift yang belum dirujuk -> berhasil
        $this->actingAs($hrAdmin)->delete("/master/shift/{$shift->shift_id}")
            ->assertSessionHas('success');

        // Hapus shift 1 yang sudah dipakai di jadwal_shift -> ditolak FK
        $this->actingAs($hrAdmin)->delete('/master/shift/1')
            ->assertSessionHas('error');
    }

    public function test_weekly_shift_pattern_generates_jadwal_and_shows_on_employee_dashboard(): void
    {
        $hrAdmin = PenggunaSistem::where('username', 'hr_admin')->firstOrFail();
        $operator11 = PenggunaSistem::where('username', 'operator_11')->firstOrFail();

        $start = Carbon::today()->startOfWeek();
        $end = $start->copy()->endOfWeek();

        // Atur pola 6 hari kerja (Senin-Jumat Pagi, Sabtu Malam lintas hari, Minggu Libur)
        $this->actingAs($hrAdmin)->post('/master/jadwal/mingguan', [
            'karyawan_id' => $operator11->karyawan_id,
            'tanggal_mulai' => $start->toDateString(),
            'tanggal_selesai' => $end->toDateString(),
            'hari' => [
                1 => 1,
                2 => 1,
                3 => 1,
                4 => 1,
                5 => 1,
                6 => 3, // SHIFT-MALAM (lintas_hari = 1)
                7 => '',
            ],
        ])->assertSessionHas('success');

        $this->assertSame(6, PolaJadwalKaryawan::where('karyawan_id', $operator11->karyawan_id)->whereNotNull('shift_id')->count());
        $this->assertSame(6, JadwalShift::where('karyawan_id', $operator11->karyawan_id)
            ->whereBetween('tanggal_kerja', [$start->toDateString(), $end->toDateString()])
            ->count());

        // Dashboard karyawan menampilkan bagian "Jadwal shift pekan ini"
        $this->actingAs($operator11)->get('/dashboard')
            ->assertStatus(200)
            ->assertSee('Jadwal shift pekan ini')
            ->assertSee('SHIFT-MALAM');

        // Bersihkan data uji
        JadwalShift::where('karyawan_id', $operator11->karyawan_id)
            ->whereBetween('tanggal_kerja', [$start->toDateString(), $end->toDateString()])
            ->delete();
        PolaJadwalKaryawan::where('karyawan_id', $operator11->karyawan_id)->delete();
    }

    public function test_all_four_reports_can_export_to_xlsx(): void
    {
        $manajer = PenggunaSistem::where('username', 'manajer_prod')->firstOrFail();
        $expectedMime = 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet';

        foreach ([
            '/laporan/rekap-unit/export?periode=2026-10',
            '/laporan/peringkat-disiplin/export?bulan=2026-10',
            '/laporan/persentase-kehadiran/export?bulan=2026-10',
            '/laporan/tren-gaji/export?mode=unit',
        ] as $url) {
            $res = $this->actingAs($manajer)->get($url);
            $res->assertStatus(200);
            $this->assertStringContainsString($expectedMime, (string) $res->headers->get('Content-Type'));
        }
    }

    public function test_hr_can_send_payslip_emails_with_bank_transfer_info(): void
    {
        Mail::fake();

        $hrAdmin = PenggunaSistem::where('username', 'hr_admin')->firstOrFail();
        $slip = SlipGaji::with('karyawan')->firstOrFail();

        $this->actingAs($hrAdmin)->post("/payroll/slip/{$slip->slip_id}/email")
            ->assertSessionHas('success');

        Mail::assertQueued(SlipGajiMail::class, function (SlipGajiMail $mail) use ($slip) {
            return $mail->hasTo($slip->karyawan->email_kantor)
                && $mail->slipGaji->slip_id === $slip->slip_id;
        });

        \Illuminate\Support\Facades\RateLimiter::clear("payroll-slip-email:{$slip->slip_id}");
        \Illuminate\Support\Facades\RateLimiter::clear("payroll-batch-email:{$slip->periode_id}");
        Mail::fake();

        $this->actingAs($hrAdmin)->post('/payroll/kirim-email', [
            'kode_periode' => '2026-10',
        ])->assertSessionHas('success');

        Mail::assertQueuedCount(40);
        \Illuminate\Support\Facades\RateLimiter::clear("payroll-batch-email:{$slip->periode_id}");
    }

    public function test_hr_dashboard_shows_hr_actions_and_absensi_orders_nearest_schedule_first(): void
    {
        $hrAdmin = PenggunaSistem::where('username', 'hr_admin')->firstOrFail();
        $operator11 = PenggunaSistem::where('username', 'operator_11')->firstOrFail();

        $this->actingAs($hrAdmin)->get('/dashboard')
            ->assertStatus(200)
            ->assertSee('Keputusan cuti tertunda')
            ->assertSee('Jadwal shift terdekat')
            ->assertSee('Status penggajian periode terbaru');

        $today = Carbon::today()->toDateString();
        $farFuture = Carbon::today()->addDays(10)->toDateString();

        JadwalShift::where('karyawan_id', $operator11->karyawan_id)
            ->whereIn('tanggal_kerja', [$today, $farFuture])
            ->delete();

        JadwalShift::create([
            'karyawan_id' => $operator11->karyawan_id,
            'shift_id' => 1,
            'tanggal_kerja' => $farFuture,
            'waktu_mulai_rencana' => "{$farFuture} 06:00:00",
            'waktu_selesai_rencana' => "{$farFuture} 14:00:00",
            'status_kehadiran' => 'TERJADWAL',
        ]);

        JadwalShift::create([
            'karyawan_id' => $operator11->karyawan_id,
            'shift_id' => 1,
            'tanggal_kerja' => $today,
            'waktu_mulai_rencana' => "{$today} 06:00:00",
            'waktu_selesai_rencana' => "{$today} 14:00:00",
            'status_kehadiran' => 'TERJADWAL',
        ]);

        $res = $this->actingAs($operator11)->get('/absensi');
        $res->assertStatus(200);
        $content = $res->getContent();
        $this->assertLessThan(strpos($content, $farFuture), strpos($content, $today));

        JadwalShift::where('karyawan_id', $operator11->karyawan_id)
            ->whereIn('tanggal_kerja', [$today, $farFuture])
            ->delete();
    }
}
