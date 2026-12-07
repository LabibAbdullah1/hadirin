<?php

namespace Tests\Feature;

use App\Models\PenggunaSistem;
use App\Models\SlipGaji;
use Tests\TestCase;

class AuthAndRoleTest extends TestCase
{
    public function test_login_page_is_accessible(): void
    {
        $this->get('/login')->assertStatus(200);
    }

    public function test_all_three_roles_can_login_and_access_dashboard(): void
    {
        foreach (['hr_admin', 'manajer_prod', 'operator_11'] as $username) {
            $response = $this->post('/login', [
                'username' => $username,
                'password' => 'password',
            ]);

            $response->assertRedirect('/dashboard');
            $this->get('/dashboard')->assertStatus(200);
            $this->post('/logout')->assertRedirect('/login');
        }
    }

    public function test_karyawan_cannot_access_hr_master_or_reports(): void
    {
        $karyawan = PenggunaSistem::where('username', 'operator_11')->firstOrFail();

        $this->actingAs($karyawan)->get('/master/karyawan')->assertStatus(403);
        $this->actingAs($karyawan)->get('/laporan/rekap-unit')->assertStatus(403);
        $this->actingAs($karyawan)->get('/audit-log')->assertStatus(403);
    }

    public function test_manajer_unit_can_access_reports_but_not_master_or_audit(): void
    {
        $manajer = PenggunaSistem::where('username', 'manajer_prod')->firstOrFail();

        $this->actingAs($manajer)->get('/laporan/rekap-unit')->assertStatus(200);
        $this->actingAs($manajer)->get('/laporan/peringkat-disiplin')->assertStatus(200);
        $this->actingAs($manajer)->get('/laporan/persentase-kehadiran')->assertStatus(200);
        $this->actingAs($manajer)->get('/laporan/tren-gaji')->assertStatus(200);
        $this->actingAs($manajer)->get('/master/karyawan')->assertStatus(403);
        $this->actingAs($manajer)->get('/audit-log')->assertStatus(403);
    }

    public function test_ab8_karyawan_cannot_view_other_employee_slip(): void
    {
        $operator11 = PenggunaSistem::where('username', 'operator_11')->firstOrFail();
        $otherSlip = SlipGaji::where('karyawan_id', '!=', $operator11->karyawan_id)->firstOrFail();
        $ownSlip = SlipGaji::where('karyawan_id', $operator11->karyawan_id)->firstOrFail();

        $this->actingAs($operator11)->get("/payroll/slip/{$otherSlip->slip_id}")->assertStatus(403);
        $this->actingAs($operator11)->get("/payroll/slip/{$ownSlip->slip_id}")->assertStatus(200);
    }

    public function test_all_hr_admin_and_karyawan_pages_render_successfully(): void
    {
        $hrAdmin = PenggunaSistem::where('username', 'hr_admin')->firstOrFail();

        foreach ([
            '/dashboard',
            '/master/unit',
            '/master/jabatan',
            '/master/karyawan',
            '/master/shift',
            '/absensi',
            '/cuti',
            '/payroll',
            '/laporan/rekap-unit',
            '/laporan/peringkat-disiplin',
            '/laporan/persentase-kehadiran',
            '/laporan/tren-gaji',
            '/audit-log',
        ] as $url) {
            $this->actingAs($hrAdmin)->get($url)->assertStatus(200);
        }

        $karyawan = PenggunaSistem::where('username', 'operator_11')->firstOrFail();
        foreach (['/dashboard', '/absensi', '/cuti', '/payroll'] as $url) {
            $this->actingAs($karyawan)->get($url)->assertStatus(200);
        }
    }

    public function test_inactive_user_is_logged_out_by_role_middleware(): void
    {
        $operator11 = PenggunaSistem::where('username', 'operator_11')->firstOrFail();
        $operator11->is_active = false;

        $this->actingAs($operator11)
            ->get('/absensi')
            ->assertRedirect('/login');
    }

    public function test_hr_can_create_employee_with_login_toggle_nonaktif_and_delete_unused(): void
    {
        $hrAdmin = PenggunaSistem::where('username', 'hr_admin')->firstOrFail();

        // 1. HR mendaftarkan karyawan baru sekaligus akun login
        $createRes = $this->actingAs($hrAdmin)->post('/master/karyawan', [
            'nik_karyawan' => 'EMP-TEST-0099',
            'no_ktp' => '1471099999990099',
            'no_rekening' => '1080099990099',
            'nama_lengkap' => 'Karyawan Uji Akun',
            'jenis_kelamin' => 'L',
            'email_kantor' => 'uji.akun99@manufaktur-hris.co.id',
            'no_hp' => '081299990099',
            'unit_id' => 7,
            'jabatan_id' => 6,
            'kode_ptkp' => 'TK/0',
            'tanggal_masuk' => '2026-12-01',
            'gaji_pokok' => 4500000,
            'buat_akun' => '1',
            'username' => 'uji_operator_99',
            'password' => 'rahasia123',
            'peran' => 'KARYAWAN',
        ]);

        $createRes->assertSessionHas('success');
        $newKaryawan = \App\Models\Karyawan::where('nik_karyawan', 'EMP-TEST-0099')->firstOrFail();
        $newAkun = PenggunaSistem::where('username', 'uji_operator_99')->firstOrFail();
        $this->assertTrue($newAkun->is_active);

        // 2. Nonaktifkan karyawan -> akun login otomatis ikut nonaktif
        $this->actingAs($hrAdmin)->patch("/master/karyawan/{$newKaryawan->karyawan_id}/toggle-status")
            ->assertSessionHas('success');

        $newKaryawan->refresh();
        $newAkun->refresh();
        $this->assertSame('NONAKTIF', $newKaryawan->status_karyawan);
        $this->assertFalse($newAkun->is_active);

        // 3. Hapus karyawan yang belum punya transaksi (bersihkan data uji)
        $this->actingAs($hrAdmin)->delete("/master/karyawan/{$newKaryawan->karyawan_id}")
            ->assertSessionHas('success');
        $this->assertNull(\App\Models\Karyawan::find($newKaryawan->karyawan_id));
    }

    public function test_hr_cannot_delete_karyawan_with_existing_transactions(): void
    {
        $hrAdmin = PenggunaSistem::where('username', 'hr_admin')->firstOrFail();

        $this->actingAs($hrAdmin)->delete('/master/karyawan/11')
            ->assertSessionHas('error');
    }

    public function test_authenticated_user_can_update_own_password_from_dashboard(): void
    {
        $operator11 = PenggunaSistem::where('username', 'operator_11')->firstOrFail();

        // Gagal jika kata sandi lama salah
        $this->actingAs($operator11)->put('/dashboard/password', [
            'current_password' => 'salah123',
            'password' => 'baru1234',
            'password_confirmation' => 'baru1234',
        ])->assertSessionHasErrors('current_password');

        // Berhasil jika kata sandi lama benar
        $this->actingAs($operator11)->put('/dashboard/password', [
            'current_password' => 'password',
            'password' => 'baru1234',
            'password_confirmation' => 'baru1234',
        ])->assertSessionHas('success');

        $operator11->refresh();
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('baru1234', $operator11->password_hash));

        // Kembalikan ke kata sandi awal agar akun uji tetap konsisten
        $this->actingAs($operator11)->put('/dashboard/password', [
            'current_password' => 'baru1234',
            'password' => 'password',
            'password_confirmation' => 'password',
        ])->assertSessionHas('success');
    }
}
