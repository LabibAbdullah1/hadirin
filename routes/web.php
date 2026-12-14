<?php

use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\Master\HariLiburController;
use App\Http\Controllers\Master\JabatanController;
use App\Http\Controllers\Master\KaryawanController;
use App\Http\Controllers\Master\ShiftJadwalController;
use App\Http\Controllers\Master\UnitOrganisasiController;
use App\Http\Controllers\Operasional\AbsensiController;
use App\Http\Controllers\Operasional\CutiController;
use App\Http\Controllers\Operasional\PayrollController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('login'));

Route::get('/cron/run', function (\Illuminate\Http\Request $request) {
    $expected = (string) config('services.cron.secret', '');
    $given = (string) $request->query('token', '');

    if ($expected === '' || ! hash_equals($expected, $given)) {
        abort(403, 'Token cron tidak valid.');
    }

    \Illuminate\Support\Facades\Artisan::call('schedule:run');

    return response()->json([
        'ok' => true,
        'output' => trim(\Illuminate\Support\Facades\Artisan::output()),
    ]);
})->name('cron.run');

Route::prefix('kiosk')->name('kiosk.')->group(function () {
    Route::get('/', [AbsensiController::class, 'kiosk'])->name('index');
    Route::post('/unlock', [AbsensiController::class, 'kioskUnlock'])->name('unlock');
    Route::post('/lock', [AbsensiController::class, 'kioskLock'])->name('lock');
    Route::post('/scan', [AbsensiController::class, 'kioskScan'])->name('scan');
});

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.attempt');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/profil', [KaryawanController::class, 'selfProfile'])->name('profil.saya');
    Route::post('/notifikasi/baca', function (\Illuminate\Http\Request $request) {
        $user = $request->user();
        $feed = \App\Support\NotificationFeed::forUser($user);
        \Illuminate\Support\Facades\Cache::put("notif-seen:{$user->user_id}", $feed['signature'], now()->addDays(7));

        return response()->json(['ok' => true]);
    })->name('notifikasi.baca');
    Route::put('/dashboard/password', [AuthController::class, 'updatePassword'])->name('password.update');

    Route::middleware('role:HR_ADMIN')->prefix('master')->name('master.')->group(function () {
        Route::get('/unit', [UnitOrganisasiController::class, 'index'])->name('unit.index');
        Route::post('/unit', [UnitOrganisasiController::class, 'store'])->name('unit.store');
        Route::put('/unit/{unit}', [UnitOrganisasiController::class, 'update'])->name('unit.update');
        Route::delete('/unit/{unit}', [UnitOrganisasiController::class, 'destroy'])->name('unit.destroy');

        Route::get('/jabatan', [JabatanController::class, 'index'])->name('jabatan.index');
        Route::post('/jabatan', [JabatanController::class, 'store'])->name('jabatan.store');
        Route::put('/jabatan/{jabatan}', [JabatanController::class, 'update'])->name('jabatan.update');
        Route::delete('/jabatan/{jabatan}', [JabatanController::class, 'destroy'])->name('jabatan.destroy');

        Route::get('/karyawan', [KaryawanController::class, 'index'])->name('karyawan.index');
        Route::get('/karyawan/{karyawan}', [KaryawanController::class, 'show'])->name('karyawan.show');
        Route::post('/karyawan', [KaryawanController::class, 'store'])->name('karyawan.store');
        Route::put('/karyawan/{karyawan}', [KaryawanController::class, 'update'])->name('karyawan.update');
        Route::patch('/karyawan/{karyawan}/toggle-status', [KaryawanController::class, 'toggleStatus'])->name('karyawan.toggle-status');
        Route::delete('/karyawan/{karyawan}', [KaryawanController::class, 'destroy'])->name('karyawan.destroy');
        Route::post('/karyawan/{karyawan}/akun', [KaryawanController::class, 'storeAkun'])->name('karyawan.akun.store');
        Route::delete('/karyawan/{karyawan}/akun', [KaryawanController::class, 'destroyAkun'])->name('karyawan.akun.destroy');
        Route::get('/karyawan/{karyawan}/kartu-qr', [AbsensiController::class, 'badge'])->name('karyawan.kartu-qr');

        Route::get('/hari-libur', [HariLiburController::class, 'index'])->name('hari-libur.index');
        Route::post('/hari-libur', [HariLiburController::class, 'store'])->name('hari-libur.store');
        Route::delete('/hari-libur/{hariLibur}', [HariLiburController::class, 'destroy'])->name('hari-libur.destroy');

        Route::get('/shift', [ShiftJadwalController::class, 'index'])->name('shift.index');
        Route::post('/shift', [ShiftJadwalController::class, 'storeShift'])->name('shift.store');
        Route::put('/shift/{shift}', [ShiftJadwalController::class, 'updateShift'])->name('shift.update');
        Route::delete('/shift/{shift}', [ShiftJadwalController::class, 'destroyShift'])->name('shift.destroy');
        Route::post('/jadwal', [ShiftJadwalController::class, 'storeJadwal'])->name('jadwal.store');
        Route::post('/jadwal/mingguan', [ShiftJadwalController::class, 'storeWeeklyPattern'])->name('jadwal.mingguan');
        Route::delete('/jadwal/{jadwal}', [ShiftJadwalController::class, 'destroyJadwal'])->name('jadwal.destroy');
    });

    Route::middleware('role:HR_ADMIN,MANAJER_UNIT,KARYAWAN')->group(function () {
        Route::get('/absensi', [AbsensiController::class, 'index'])->name('absensi.index');
        Route::get('/absensi/kartu-saya', [AbsensiController::class, 'myBadge'])->name('absensi.kartu-saya');
        Route::post('/absensi/masuk', [AbsensiController::class, 'scanMasuk'])->name('absensi.masuk');
        Route::post('/absensi/pulang', [AbsensiController::class, 'scanPulang'])->name('absensi.pulang');

        Route::get('/cuti', [CutiController::class, 'index'])->name('cuti.index');
        Route::post('/cuti', [CutiController::class, 'store'])->name('cuti.store');
        Route::get('/cuti/{cuti}/lampiran', [CutiController::class, 'downloadLampiran'])->name('cuti.lampiran');

        Route::get('/payroll', [PayrollController::class, 'index'])->name('payroll.index');
        Route::get('/payroll/slip/{slipGaji}', [PayrollController::class, 'showSlip'])->name('payroll.slip');
        Route::get('/payroll/slip/{slipGaji}/pdf', [PayrollController::class, 'downloadPdf'])->name('payroll.slip.pdf');
    });

    Route::middleware('role:HR_ADMIN')->group(function () {
        Route::get('/absensi/kiosk', fn () => redirect()->route('kiosk.index'))->name('absensi.kiosk');
        Route::post('/cuti/{cuti}/keputusan', [CutiController::class, 'approve'])->name('cuti.approve');
        Route::post('/payroll/periode', [PayrollController::class, 'storePeriode'])->name('payroll.periode.store');
        Route::put('/payroll/periode/{periode}', [PayrollController::class, 'updatePeriode'])->name('payroll.periode.update');
        Route::delete('/payroll/periode/{periode}', [PayrollController::class, 'destroyPeriode'])->name('payroll.periode.destroy');
        Route::post('/payroll/proses', [PayrollController::class, 'proses'])->name('payroll.proses');
        Route::get('/payroll/periode/{periode}/export-bank', [PayrollController::class, 'exportBankCsv'])->name('payroll.export-bank');
        Route::post('/payroll/slip/{slipGaji}/email', [PayrollController::class, 'sendEmail'])->name('payroll.slip.email');
        Route::post('/payroll/kirim-email', [PayrollController::class, 'sendBatchEmail'])->name('payroll.email.batch');
        Route::get('/audit-log', [AuditLogController::class, 'index'])->name('audit.index');
    });

    Route::middleware('role:HR_ADMIN')->group(function () {
        Route::view('/panduan-hr', 'panduan-hr')->name('panduan.hr');
    });

    Route::middleware('role:HR_ADMIN,MANAJER_UNIT')->prefix('laporan')->name('laporan.')->group(function () {
        Route::get('/rekap-unit', [LaporanController::class, 'rekapUnit'])->name('rekap-unit');
        Route::get('/rekap-unit/export', [LaporanController::class, 'exportRekapUnit'])->name('rekap-unit.export');
        Route::get('/peringkat-disiplin', [LaporanController::class, 'peringkatDisiplin'])->name('peringkat-disiplin');
        Route::get('/peringkat-disiplin/export', [LaporanController::class, 'exportPeringkatDisiplin'])->name('peringkat-disiplin.export');
        Route::get('/persentase-kehadiran', [LaporanController::class, 'persentaseKehadiran'])->name('persentase-kehadiran');
        Route::get('/persentase-kehadiran/export', [LaporanController::class, 'exportPersentaseKehadiran'])->name('persentase-kehadiran.export');
        Route::get('/tren-gaji', [LaporanController::class, 'trenGaji'])->name('tren-gaji');
        Route::get('/tren-gaji/export', [LaporanController::class, 'exportTrenGaji'])->name('tren-gaji.export');
    });
});
