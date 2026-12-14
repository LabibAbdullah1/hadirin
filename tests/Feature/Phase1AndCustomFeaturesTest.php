<?php

namespace Tests\Feature;

use App\Models\Jabatan;
use App\Models\Karyawan;
use App\Models\PengajuanCuti;
use App\Models\PenggunaSistem;
use App\Models\PeriodeGaji;
use App\Models\UnitOrganisasi;
use App\Support\NotificationFeed;
use App\Support\RealtimePayrollEstimator;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class Phase1AndCustomFeaturesTest extends TestCase
{
    public function test_employee_profile_pages_and_tenure_accessor(): void
    {
        $hrAdmin = PenggunaSistem::where('username', 'hr_admin')->firstOrFail();
        $operator = PenggunaSistem::where('username', 'operator_11')->firstOrFail();
        $karyawan = Karyawan::findOrFail($operator->karyawan_id);

        $this->assertNotSame('-', $karyawan->masa_kerja_label);

        $this->actingAs($hrAdmin)
            ->get("/master/karyawan/{$karyawan->karyawan_id}")
            ->assertStatus(200)
            ->assertSee($karyawan->nama_lengkap);

        $this->actingAs($operator)
            ->get('/profil')
            ->assertStatus(200)
            ->assertSee($karyawan->nik_karyawan);
    }

    public function test_jabatan_unit_sync_and_realtime_payroll_and_notifications(): void
    {
        $hrAdmin = PenggunaSistem::where('username', 'hr_admin')->firstOrFail();
        $operator = PenggunaSistem::where('username', 'operator_11')->firstOrFail();
        $unit = UnitOrganisasi::firstOrFail();

        $jab = Jabatan::create([
            'unit_id' => $unit->unit_id,
            'kode_jabatan' => 'JAB-TEST-SYNC',
            'nama_jabatan' => 'Staff Uji Sinkron',
            'level_jabatan' => 2,
            'gaji_min' => 5000000,
            'gaji_max' => 8000000,
            'tunjangan_jabatan' => 500000,
        ]);

        $this->assertSame((int) $unit->unit_id, (int) $jab->unit_id);
        $jab->delete();

        $hrSummary = RealtimePayrollEstimator::forHr('2026-10');
        $this->assertGreaterThan(0, $hrSummary['jumlah_karyawan']);
        $this->assertGreaterThan(0, $hrSummary['total_gaji_bersih']);

        $empProgress = RealtimePayrollEstimator::forEmployee((int) $operator->karyawan_id, '2026-10');
        $this->assertNotNull($empProgress);
        $this->assertGreaterThanOrEqual(0, $empProgress['persen_tabung']);
        $this->assertLessThanOrEqual(100, $empProgress['persen_tabung']);

        $feed = NotificationFeed::forUser($hrAdmin);
        $this->assertArrayHasKey('count', $feed);
        $this->assertArrayHasKey('items', $feed);
    }

    public function test_sick_leave_over_one_day_requires_medical_certificate(): void
    {
        Storage::fake('local');
        $operator = PenggunaSistem::where('username', 'operator_11')->firstOrFail();

        // Tanpa lampiran untuk sakit > 1 hari -> ditolak validasi
        $this->actingAs($operator)
            ->post('/cuti', [
                'jenis_cuti_id' => 2, // CT-SKT
                'tanggal_mulai' => '2027-02-01',
                'tanggal_selesai' => '2027-02-03',
                'alasan' => 'Demam tinggi',
            ])
            ->assertSessionHasErrors('lampiran_surat_sakit');

        // Dengan lampiran -> diterima & dapat diunduh
        $file = UploadedFile::fake()->create('surat_dokter.pdf', 100, 'application/pdf');
        $this->actingAs($operator)
            ->post('/cuti', [
                'jenis_cuti_id' => 2,
                'tanggal_mulai' => '2027-02-01',
                'tanggal_selesai' => '2027-02-03',
                'alasan' => 'Demam tinggi',
                'lampiran_surat_sakit' => $file,
            ])
            ->assertSessionHas('success');

        $cuti = PengajuanCuti::where('karyawan_id', $operator->karyawan_id)
            ->whereDate('tanggal_mulai', '2027-02-01')
            ->firstOrFail();

        $this->assertNotNull($cuti->lampiran_surat_sakit);
        $this->actingAs($operator)->get("/cuti/{$cuti->cuti_id}/lampiran")->assertStatus(200);

        $cuti->delete();
    }

    public function test_login_rate_limiter_blocks_after_five_failed_attempts(): void
    {
        $key = 'login:hr_admin|127.0.0.1';
        RateLimiter::clear($key);

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', [
                'username' => 'hr_admin',
                'password' => 'wrong-pass',
            ])->assertSessionHasErrors('username');
        }

        $res = $this->post('/login', [
            'username' => 'hr_admin',
            'password' => 'wrong-pass',
        ]);
        $res->assertSessionHasErrors('username');
        $this->assertStringContainsString('Terlalu banyak percobaan', (string) session('errors')->first('username'));

        RateLimiter::clear($key);
    }

    public function test_hr_can_edit_and_delete_draft_payroll_period_but_not_final(): void
    {
        $hrAdmin = PenggunaSistem::where('username', 'hr_admin')->firstOrFail();

        $this->actingAs($hrAdmin)->post('/payroll/periode', [
            'kode_periode' => '2027-03',
            'tanggal_awal' => '2027-03-01',
            'tanggal_akhir' => '2027-03-31',
        ])->assertSessionHas('success');

        $draft = PeriodeGaji::where('kode_periode', '2027-03')->firstOrFail();

        $this->actingAs($hrAdmin)->put("/payroll/periode/{$draft->periode_id}", [
            'kode_periode' => '2027-04',
            'tanggal_awal' => '2027-04-01',
            'tanggal_akhir' => '2027-04-30',
        ])->assertSessionHas('success');

        $this->assertDatabaseHas('periode_gaji', ['periode_id' => $draft->periode_id, 'kode_periode' => '2027-04']);

        $this->actingAs($hrAdmin)->delete("/payroll/periode/{$draft->periode_id}")
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('periode_gaji', ['periode_id' => $draft->periode_id]);

        $final = PeriodeGaji::where('status_periode', 'FINAL')->first();
        if ($final) {
            $this->actingAs($hrAdmin)->put("/payroll/periode/{$final->periode_id}", [
                'kode_periode' => $final->kode_periode,
                'tanggal_awal' => '2026-10-01',
                'tanggal_akhir' => '2026-10-31',
            ])->assertSessionHas('error');

            $this->actingAs($hrAdmin)->delete("/payroll/periode/{$final->periode_id}")
                ->assertSessionHas('error');
        }
    }

    public function test_payroll_email_prevents_duplicate_or_spam_queueing(): void
    {
        Mail::fake();
        $hrAdmin = PenggunaSistem::where('username', 'hr_admin')->firstOrFail();
        $periode = PeriodeGaji::where('status_periode', 'FINAL')->firstOrFail();
        $slip = \App\Models\SlipGaji::where('periode_id', $periode->periode_id)->firstOrFail();

        RateLimiter::clear("payroll-slip-email:{$slip->slip_id}");
        RateLimiter::clear("payroll-batch-email:{$periode->periode_id}");

        $this->actingAs($hrAdmin)->post("/payroll/slip/{$slip->slip_id}/email")
            ->assertSessionHas('success');

        $this->actingAs($hrAdmin)->post("/payroll/slip/{$slip->slip_id}/email")
            ->assertSessionHas('error');

        $this->actingAs($hrAdmin)->post('/payroll/kirim-email', [
            'kode_periode' => $periode->kode_periode,
        ])->assertSessionHas('success');

        $this->actingAs($hrAdmin)->post('/payroll/kirim-email', [
            'kode_periode' => $periode->kode_periode,
        ])->assertSessionHas('error');

        RateLimiter::clear("payroll-slip-email:{$slip->slip_id}");
        RateLimiter::clear("payroll-batch-email:{$periode->periode_id}");
    }
}
