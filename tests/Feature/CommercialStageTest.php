<?php

namespace Tests\Feature;

use App\Models\Absensi;
use App\Models\JadwalShift;
use App\Models\Karyawan;
use App\Models\LogAktivitasHris;
use App\Models\MasterHariLibur;
use App\Models\PenggunaSistem;
use App\Models\PeriodeGaji;
use App\Models\PolaJadwalKaryawan;
use App\Models\SlipGaji;
use App\Support\QrBadgeService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class CommercialStageTest extends TestCase
{
    public function test_qr_badge_rejects_forged_token_and_kiosk_records_server_time_attendance(): void
    {
        $karyawan = Karyawan::findOrFail(11);

        // Sebelum PIN dibuka, scan ditolak (401)
        $this->postJson('/kiosk/scan', [
            'qr_token' => QrBadgeService::tokenFor($karyawan),
            'mode' => 'MASUK',
        ])->assertStatus(401);

        // PIN salah ditolak
        $this->post('/kiosk/unlock', ['pin' => '000000'])
            ->assertSessionHasErrors('pin');

        // Buka Kiosk dengan PIN valid tanpa perlu login HR_ADMIN
        $this->post('/kiosk/unlock', ['pin' => (string) env('KIOSK_PIN', '123456')])
            ->assertRedirect('/kiosk');

        // Token palsu ditolak
        $this->postJson('/kiosk/scan', [
            'qr_token' => 'HRIS-QR|11|EMP-2026-0011|forgedsignature00',
            'mode' => 'MASUK',
        ])->assertStatus(422)->assertJson(['ok' => false]);

        // Input sederhana NIK (dengan atau tanpa tanda hubung) juga dikenali
        $this->assertNotNull(QrBadgeService::verify('EMP-2026-0011'));
        $this->assertNotNull(QrBadgeService::verify('emp20260011'));
        $this->assertNotNull(QrBadgeService::verify('11'));

        // Siapkan jadwal hari ini tepat pada jam sekarang agar masuk jendela toleransi
        $today = now()->toDateString();
        $mulai = now()->copy()->addMinutes(5);
        $selesai = $mulai->copy()->addHours(8);

        JadwalShift::where('karyawan_id', $karyawan->karyawan_id)
            ->whereDate('tanggal_kerja', $today)
            ->delete();

        $jadwal = JadwalShift::create([
            'karyawan_id' => $karyawan->karyawan_id,
            'shift_id' => 1,
            'tanggal_kerja' => $today,
            'waktu_mulai_rencana' => $mulai->format('Y-m-d H:i:s'),
            'waktu_selesai_rencana' => $selesai->format('Y-m-d H:i:s'),
            'status_kehadiran' => 'TERJADWAL',
        ]);

        $validToken = QrBadgeService::tokenFor($karyawan);

        $this->postJson('/kiosk/scan', [
            'qr_token' => $validToken,
            'mode' => 'MASUK',
        ])->assertStatus(200)->assertJson(['ok' => true, 'mode' => 'MASUK']);

        $absensi = Absensi::where('jadwal_id', $jadwal->jadwal_id)->firstOrFail();
        $this->assertSame('QR_CODE', $absensi->metode_scan);

        // Bersihkan data uji
        $absensi->delete();
        $jadwal->delete();
        LogAktivitasHris::where('nama_tabel', 'kiosk_pos')->delete();
    }

    public function test_kiosk_pin_rate_limit_blocks_brute_force_and_logs_audit(): void
    {
        RateLimiter::clear('kiosk-unlock:127.0.0.1');

        for ($i = 0; $i < 5; $i++) {
            $this->post('/kiosk/unlock', ['pin' => '000000'])
                ->assertSessionHasErrors('pin');
        }

        $res = $this->post('/kiosk/unlock', ['pin' => '000000']);
        $res->assertSessionHasErrors('pin');
        $this->assertTrue(LogAktivitasHris::where('nama_tabel', 'kiosk_pos')->where('aksi', 'REJECT')->exists());

        RateLimiter::clear('kiosk-unlock:127.0.0.1');
        LogAktivitasHris::where('nama_tabel', 'kiosk_pos')->delete();
    }

    public function test_master_hari_libur_crud_and_weekly_generator_skips_holiday(): void
    {
        $hrAdmin = PenggunaSistem::where('username', 'hr_admin')->firstOrFail();
        $operator11 = PenggunaSistem::where('username', 'operator_11')->firstOrFail();

        $monday = Carbon::today()->startOfWeek()->addWeeks(3);
        $wednesday = $monday->copy()->addDays(2);
        $sunday = $monday->copy()->endOfWeek();

        MasterHariLibur::whereDate('tanggal', $wednesday->toDateString())->delete();
        JadwalShift::where('karyawan_id', $operator11->karyawan_id)
            ->whereBetween('tanggal_kerja', [$monday->toDateString(), $sunday->toDateString()])
            ->delete();

        $this->actingAs($hrAdmin)->post('/master/hari-libur', [
            'tanggal' => $wednesday->toDateString(),
            'nama_libur' => 'Libur Uji Nasional',
            'is_cuti_bersama' => '0',
        ])->assertSessionHas('success');

        $this->actingAs($hrAdmin)->post('/master/jadwal/mingguan', [
            'karyawan_id' => $operator11->karyawan_id,
            'tanggal_mulai' => $monday->toDateString(),
            'tanggal_selesai' => $sunday->toDateString(),
            'hari' => [1 => 1, 2 => 1, 3 => 1, 4 => 1, 5 => 1, 6 => '', 7 => ''],
        ])->assertSessionHas('success');

        // 5 hari kerja minus 1 hari libur = 4 jadwal terbuat
        $this->assertSame(4, JadwalShift::where('karyawan_id', $operator11->karyawan_id)
            ->whereBetween('tanggal_kerja', [$monday->toDateString(), $sunday->toDateString()])
            ->count());

        $libur = MasterHariLibur::whereDate('tanggal', $wednesday->toDateString())->firstOrFail();
        $this->actingAs($hrAdmin)->delete("/master/hari-libur/{$libur->libur_id}")
            ->assertSessionHas('success');

        JadwalShift::where('karyawan_id', $operator11->karyawan_id)
            ->whereBetween('tanggal_kerja', [$monday->toDateString(), $sunday->toDateString()])
            ->delete();
        PolaJadwalKaryawan::where('karyawan_id', $operator11->karyawan_id)->delete();
    }

    public function test_ter_pph21_and_separated_bpjs_components_in_database(): void
    {
        $terOkt = DB::selectOne("SELECT fn_hitung_pph21_ter_bulanan(10000000.00, 'TK/0', 10) AS pph");
        $this->assertEquals(200000.00, (float) $terOkt->pph);

        $komponen = DB::table('komponen_gaji')
            ->whereIn('kode_komponen', ['POT_JHT', 'POT_JP', 'POT_BPJS_KES'])
            ->pluck('kode_komponen')
            ->all();
        $this->assertCount(3, $komponen);
    }

    public function test_slip_pdf_and_bank_transfer_csv_endpoints(): void
    {
        $hrAdmin = PenggunaSistem::where('username', 'hr_admin')->firstOrFail();
        $slip = SlipGaji::firstOrFail();
        $periode = PeriodeGaji::firstOrFail();

        $pdfRes = $this->actingAs($hrAdmin)->get("/payroll/slip/{$slip->slip_id}/pdf");
        $pdfRes->assertStatus(200);
        $this->assertStringContainsString('application/pdf', (string) $pdfRes->headers->get('Content-Type'));

        $csvRes = $this->actingAs($hrAdmin)->get("/payroll/periode/{$periode->periode_id}/export-bank");
        $csvRes->assertStatus(200);
        $this->assertStringContainsString('text/csv', (string) $csvRes->headers->get('Content-Type'));
    }

    public function test_manajer_unit_can_access_personal_features_but_cannot_view_other_slips_or_hr_actions(): void
    {
        $manajer = PenggunaSistem::where('peran', 'MANAJER_UNIT')->firstOrFail();

        $this->actingAs($manajer)->get('/absensi')->assertStatus(200);
        $this->actingAs($manajer)->get('/absensi/kartu-saya')->assertStatus(200);
        $this->actingAs($manajer)->get('/cuti')->assertStatus(200);
        $this->actingAs($manajer)->get('/payroll')->assertStatus(200);
        $this->actingAs($manajer)->get('/panduan-hr')->assertStatus(403);

        $ownSlip = SlipGaji::where('karyawan_id', $manajer->karyawan_id)->first();
        if ($ownSlip) {
            $this->actingAs($manajer)->get("/payroll/slip/{$ownSlip->slip_id}")->assertStatus(200);
        }

        $otherSlip = SlipGaji::where('karyawan_id', '!=', $manajer->karyawan_id)->first();
        if ($otherSlip) {
            $this->actingAs($manajer)->get("/payroll/slip/{$otherSlip->slip_id}")->assertStatus(403);
        }

        $this->actingAs($manajer)->post('/payroll/proses', [
            'kode_periode' => '2026-10',
        ])->assertStatus(403);
    }
}
