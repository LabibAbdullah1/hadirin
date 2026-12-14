<?php

namespace App\Http\Controllers\Operasional;

use App\Http\Controllers\Controller;
use App\Models\JadwalShift;
use App\Models\Karyawan;
use App\Models\LogAktivitasHris;
use App\Support\DatabaseErrorParser;
use App\Support\QrBadgeService;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\View\View;

class AbsensiController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $karyawanId = $user->isHrAdmin()
            ? (int) $request->query('karyawan_id', $user->karyawan_id ?? 2)
            : (int) $user->karyawan_id;

        $karyawans = $user->isHrAdmin()
            ? Karyawan::where('status_karyawan', 'AKTIF')->orderBy('nik_karyawan')->get()
            : Karyawan::where('karyawan_id', $karyawanId)->get();

        $today = now()->toDateString();
        $jadwals = JadwalShift::with(['karyawan', 'shift', 'absensi'])
            ->when($karyawanId > 0, fn ($q) => $q->where('karyawan_id', $karyawanId))
            ->orderByRaw('(tanggal_kerja < ?) ASC, ABS(DATEDIFF(tanggal_kerja, ?)) ASC, waktu_mulai_rencana ASC', [$today, $today])
            ->paginate(12)
            ->withQueryString();

        $karyawanAktif = ! $user->isHrAdmin() ? $karyawans->first() : null;
        $qrSvg = $karyawanAktif ? QrBadgeService::pngDataUri($karyawanAktif) : null;

        return view('operasional.absensi.index', compact('user', 'karyawans', 'karyawanId', 'jadwals', 'karyawanAktif', 'qrSvg'));
    }

    public function kiosk(Request $request): View
    {
        $unlocked = (bool) $request->session()->get('kiosk_unlocked', false);

        return view('operasional.absensi.kiosk', compact('unlocked'));
    }

    public function kioskUnlock(Request $request): RedirectResponse
    {
        $rateKey = 'kiosk-unlock:' . $request->ip();

        if (RateLimiter::tooManyAttempts($rateKey, 5)) {
            $seconds = RateLimiter::availableIn($rateKey);

            LogAktivitasHris::create([
                'tahun_log' => (int) now()->format('Y'),
                'waktu_log' => now(),
                'nama_tabel' => 'kiosk_pos',
                'aksi' => 'REJECT',
                'record_id' => (string) $request->ip(),
                'user_db' => 'KIOSK_PIN',
                'keterangan' => "Percobaan PIN Kiosk diblokir sementara ({$seconds} detik) dari IP {$request->ip()}.",
            ]);

            return back()->withErrors([
                'pin' => "Terlalu banyak percobaan PIN salah. Coba lagi dalam {$seconds} detik.",
            ]);
        }

        $data = $request->validate([
            'pin' => ['required', 'string', 'max:20'],
        ]);

        $expectedPin = (string) (config('services.kiosk.pin') ?? (app()->environment('production') ? '' : '123456'));
        if ($expectedPin === '') {
            return back()->withErrors(['pin' => 'PIN Kiosk belum dikonfigurasi pada server (.env KIOSK_PIN).']);
        }

        if (! hash_equals($expectedPin, trim($data['pin']))) {
            RateLimiter::hit($rateKey, 60);

            return back()->withErrors(['pin' => 'PIN Kiosk Pos tidak sesuai.']);
        }

        RateLimiter::clear($rateKey);
        $request->session()->put('kiosk_unlocked', true);

        LogAktivitasHris::create([
            'tahun_log' => (int) now()->format('Y'),
            'waktu_log' => now(),
            'nama_tabel' => 'kiosk_pos',
            'aksi' => 'INSERT',
            'record_id' => (string) $request->ip(),
            'user_db' => 'KIOSK_PIN',
            'keterangan' => "Kiosk QR Pos dibuka dari IP {$request->ip()}.",
        ]);

        return redirect()->route('kiosk.index')->with('success', 'Kiosk QR berhasil dibuka.');
    }

    public function kioskLock(Request $request): RedirectResponse
    {
        $request->session()->forget('kiosk_unlocked');

        LogAktivitasHris::create([
            'tahun_log' => (int) now()->format('Y'),
            'waktu_log' => now(),
            'nama_tabel' => 'kiosk_pos',
            'aksi' => 'UPDATE',
            'record_id' => (string) $request->ip(),
            'user_db' => 'KIOSK_PIN',
            'keterangan' => "Kiosk QR Pos dikunci dari IP {$request->ip()}.",
        ]);

        return redirect()->route('kiosk.index')->with('success', 'Kiosk QR dikunci.');
    }

    public function kioskScan(Request $request): JsonResponse
    {
        if (! $request->session()->get('kiosk_unlocked', false)) {
            return response()->json([
                'ok' => false,
                'message' => 'Sesi Kiosk terkunci. Masukkan PIN Pos terlebih dahulu.',
            ], 401);
        }

        $data = $request->validate([
            'qr_token' => ['required', 'string', 'max:150'],
            'mode' => ['required', 'in:MASUK,PULANG'],
            'test_without_shift' => ['nullable', 'boolean'],
        ]);

        $karyawan = QrBadgeService::verify($data['qr_token']);
        if (! $karyawan) {
            return response()->json([
                'ok' => false,
                'message' => 'Kartu QR tidak valid, kedaluwarsa, atau karyawan nonaktif.',
            ], 422);
        }

        // Gunakan waktu server mutlak agar jam perangkat kiosk tidak dapat dimanipulasi.
        $serverTime = now()->format('Y-m-d H:i:s');

        if (app()->environment('local') && $request->boolean('test_without_shift')) {
            return response()->json([
                'ok' => true,
                'message' => "[MODE UJI LOKAL] QR valid & terbaca untuk {$karyawan->nama_lengkap} ({$data['mode']}) pada {$serverTime} tanpa wajib jadwal shift.",
                'karyawan' => [
                    'nik' => $karyawan->nik_karyawan,
                    'nama' => $karyawan->nama_lengkap,
                    'unit' => $karyawan->unit->nama_unit,
                ],
                'waktu' => $serverTime,
                'mode' => $data['mode'],
            ]);
        }

        try {
            if ($data['mode'] === 'MASUK') {
                DB::statement('CALL sp_catat_absensi_masuk(?, ?, ?)', [
                    $karyawan->karyawan_id,
                    $serverTime,
                    'QR_CODE',
                ]);
                $pesan = "Scan masuk berhasil untuk {$karyawan->nama_lengkap} pada {$serverTime}.";
            } else {
                DB::statement('CALL sp_catat_absensi_pulang(?, ?)', [
                    $karyawan->karyawan_id,
                    $serverTime,
                ]);
                $pesan = "Scan pulang berhasil untuk {$karyawan->nama_lengkap} pada {$serverTime}.";
            }

            return response()->json([
                'ok' => true,
                'message' => $pesan,
                'karyawan' => [
                    'nik' => $karyawan->nik_karyawan,
                    'nama' => $karyawan->nama_lengkap,
                    'unit' => $karyawan->unit->nama_unit,
                ],
                'waktu' => $serverTime,
                'mode' => $data['mode'],
            ]);
        } catch (QueryException $e) {
            return response()->json([
                'ok' => false,
                'message' => DatabaseErrorParser::message($e),
            ], 422);
        }
    }

    public function badge(Karyawan $karyawan): View
    {
        $karyawan->load(['unit', 'jabatan']);
        $qrSvg = QrBadgeService::pngDataUri($karyawan);
        $qrToken = QrBadgeService::tokenFor($karyawan);

        return view('operasional.absensi.kartu-qr', compact('karyawan', 'qrSvg', 'qrToken'));
    }

    public function myBadge(Request $request): View
    {
        $karyawan = Karyawan::with(['unit', 'jabatan'])->findOrFail($request->user()->karyawan_id);
        $qrSvg = QrBadgeService::pngDataUri($karyawan);
        $qrToken = QrBadgeService::tokenFor($karyawan);

        return view('operasional.absensi.kartu-qr', compact('karyawan', 'qrSvg', 'qrToken'));
    }

    public function scanMasuk(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'karyawan_id' => ['required', 'integer', 'exists:karyawan,karyawan_id'],
            'waktu_scan' => ['required', 'date'],
            'metode_scan' => ['required', 'in:MESIN_FINGERPRINT,FACE_RECOGNITION,KOREKSI_HR,QR_CODE'],
        ]);

        $waktuScan = date('Y-m-d H:i:s', strtotime($data['waktu_scan']));

        try {
            DB::statement('CALL sp_catat_absensi_masuk(?, ?, ?)', [
                (int) $data['karyawan_id'],
                $waktuScan,
                $data['metode_scan'],
            ]);

            return back()->with('success', "Scan masuk tercatat pada {$waktuScan}.");
        } catch (QueryException $e) {
            return back()->withInput()->with('error', DatabaseErrorParser::message($e));
        }
    }

    public function scanPulang(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'karyawan_id' => ['required', 'integer', 'exists:karyawan,karyawan_id'],
            'waktu_scan_pulang' => ['required', 'date'],
        ]);

        $waktuPulang = date('Y-m-d H:i:s', strtotime($data['waktu_scan_pulang']));

        try {
            DB::statement('CALL sp_catat_absensi_pulang(?, ?)', [
                (int) $data['karyawan_id'],
                $waktuPulang,
            ]);

            return back()->with('success', "Scan pulang tercatat pada {$waktuPulang}.");
        } catch (QueryException $e) {
            return back()->withInput()->with('error', DatabaseErrorParser::message($e));
        }
    }
}
