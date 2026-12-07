<?php

namespace Tests\Feature;

use App\Models\PenggunaSistem;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DatabaseFirstBusinessRulesTest extends TestCase
{
    public function test_trigger_rejects_invalid_unit_hierarchy(): void
    {
        $hrAdmin = PenggunaSistem::where('username', 'hr_admin')->firstOrFail();

        $response = $this->actingAs($hrAdmin)->post('/master/unit', [
            'parent_id' => 1, // DIREKTORAT
            'kode_unit' => 'SEK-INVALID',
            'nama_unit' => 'Seksi Langsung Di Bawah Direktorat',
            'tingkat' => 'SEKSI',
        ]);

        $response->assertSessionHas('error');
        $this->assertStringContainsString('Urutan hierarki organisasi', session('error'));
    }

    public function test_trigger_rejects_karyawan_salary_outside_jabatan_range(): void
    {
        $hrAdmin = PenggunaSistem::where('username', 'hr_admin')->firstOrFail();

        $response = $this->actingAs($hrAdmin)->post('/master/karyawan', [
            'nik_karyawan' => 'EMP-TEST-9999',
            'no_ktp' => '1471099999999999',
            'no_rekening' => '108009999999',
            'nama_lengkap' => 'Uji Rentang Gaji',
            'jenis_kelamin' => 'L',
            'email_kantor' => 'uji.rentang@manufaktur-hris.co.id',
            'no_hp' => '081299998888',
            'unit_id' => 7,
            'jabatan_id' => 6, // Operator Junior max 5.5jt
            'kode_ptkp' => 'TK/0',
            'tanggal_masuk' => '2026-11-01',
            'gaji_pokok' => 50000000,
        ]);

        $response->assertSessionHas('error');
        $this->assertStringContainsString('di luar rentang gaji jabatan', session('error'));
    }

    public function test_trigger_rejects_cuti_exceeding_saldo_kuota_even_if_jumlah_hari_tampered(): void
    {
        $operator11 = PenggunaSistem::where('username', 'operator_11')->firstOrFail();

        $response = $this->actingAs($operator11)->post('/cuti', [
            'jenis_cuti_id' => 1,
            'tanggal_mulai' => '2026-12-01',
            'tanggal_selesai' => '2026-12-15',
            'jumlah_hari' => 1, // Upaya manipulasi jumlah hari di klien
            'alasan' => 'Uji saldo cuti tidak mencukupi',
        ]);

        $response->assertSessionHas('error');
        $this->assertStringContainsString('melebihi sisa saldo cuti', session('error'));
    }

    public function test_trigger_rejects_karyawan_salary_update_outside_jabatan_range(): void
    {
        $hrAdmin = PenggunaSistem::where('username', 'hr_admin')->firstOrFail();
        $karyawan = \App\Models\Karyawan::findOrFail(11);

        $response = $this->actingAs($hrAdmin)->put("/master/karyawan/{$karyawan->karyawan_id}", [
            'nama_lengkap' => $karyawan->nama_lengkap,
            'no_hp' => $karyawan->no_hp,
            'no_rekening' => $karyawan->no_rekening,
            'unit_id' => $karyawan->unit_id,
            'jabatan_id' => $karyawan->jabatan_id,
            'kode_ptkp' => $karyawan->kode_ptkp,
            'tanggal_masuk' => $karyawan->tanggal_masuk->format('Y-m-d'),
            'status_karyawan' => $karyawan->status_karyawan,
            'gaji_pokok' => 95000000,
        ]);

        $response->assertSessionHas('error');
        $this->assertStringContainsString('di luar rentang gaji jabatan', session('error'));
    }

    public function test_mysql_laporan_connection_is_restricted_to_views_only(): void
    {
        $laporan = DB::connection('mysql_laporan');

        $publik = $laporan->table('vw_karyawan_publik')->first();
        $this->assertNotNull($publik);
        $this->assertStringContainsString('********', $publik->no_ktp_masked);

        $this->expectException(QueryException::class);
        $laporan->table('slip_gaji')->first();
    }
}
