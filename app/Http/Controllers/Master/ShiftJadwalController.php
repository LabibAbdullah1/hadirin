<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\JadwalShift;
use App\Models\Karyawan;
use App\Models\MasterHariLibur;
use App\Models\MasterShift;
use App\Models\PolaJadwalKaryawan;
use App\Support\DatabaseErrorParser;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ShiftJadwalController extends Controller
{
    public function index(Request $request): View
    {
        $tanggal = $request->query('tanggal');
        $shiftId = $request->query('shift_id');
        $selectedKaryawanId = (int) $request->query('pola_karyawan_id', 0);

        $shifts = MasterShift::orderBy('shift_id')->get();
        $karyawans = Karyawan::where('status_karyawan', 'AKTIF')->orderBy('nik_karyawan')->get();

        if ($selectedKaryawanId <= 0 && $karyawans->isNotEmpty()) {
            $selectedKaryawanId = (int) $karyawans->first()->karyawan_id;
        }

        $polaHari = PolaJadwalKaryawan::where('karyawan_id', $selectedKaryawanId)
            ->pluck('shift_id', 'hari_iso')
            ->all();

        $today = now()->toDateString();
        $jadwals = JadwalShift::with(['karyawan.unit', 'shift'])
            ->when($tanggal, fn ($q) => $q->whereDate('tanggal_kerja', $tanggal))
            ->when($shiftId, fn ($q) => $q->where('shift_id', $shiftId))
            ->orderByRaw('(tanggal_kerja < ?) ASC, ABS(DATEDIFF(tanggal_kerja, ?)) ASC, waktu_mulai_rencana ASC', [$today, $today])
            ->orderBy('karyawan_id')
            ->paginate(15)
            ->withQueryString();

        return view('master.shift.index', compact(
            'shifts',
            'karyawans',
            'jadwals',
            'tanggal',
            'shiftId',
            'selectedKaryawanId',
            'polaHari'
        ));
    }

    public function storeShift(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'kode_shift' => ['required', 'string', 'max:15'],
            'nama_shift' => ['required', 'string', 'max:60'],
            'jam_masuk' => ['required', 'date_format:H:i'],
            'jam_pulang' => ['required', 'date_format:H:i'],
            'lintas_hari' => ['required', 'boolean'],
            'tunjangan_shift' => ['required', 'numeric', 'min:0'],
        ]);

        try {
            $data['kode_shift'] = strtoupper(trim($data['kode_shift']));
            $data['jam_masuk'] .= ':00';
            $data['jam_pulang'] .= ':00';
            MasterShift::create($data);

            return back()->with('success', 'Master shift berhasil ditambahkan.');
        } catch (QueryException $e) {
            return back()->withInput()->with('error', DatabaseErrorParser::message($e));
        }
    }

    public function updateShift(Request $request, MasterShift $shift): RedirectResponse
    {
        $data = $request->validate([
            'kode_shift' => ['required', 'string', 'max:15'],
            'nama_shift' => ['required', 'string', 'max:60'],
            'jam_masuk' => ['required', 'date_format:H:i'],
            'jam_pulang' => ['required', 'date_format:H:i'],
            'lintas_hari' => ['required', 'boolean'],
            'tunjangan_shift' => ['required', 'numeric', 'min:0'],
        ]);

        try {
            $data['kode_shift'] = strtoupper(trim($data['kode_shift']));
            $data['jam_masuk'] .= ':00';
            $data['jam_pulang'] .= ':00';
            $shift->update($data);

            return back()->with('success', "Master shift {$shift->kode_shift} berhasil diperbarui.");
        } catch (QueryException $e) {
            return back()->with('error', DatabaseErrorParser::message($e));
        }
    }

    public function destroyShift(MasterShift $shift): RedirectResponse
    {
        try {
            $kode = $shift->kode_shift;
            $shift->delete();

            return back()->with('success', "Master shift {$kode} berhasil dihapus.");
        } catch (QueryException $e) {
            return back()->with('error', DatabaseErrorParser::message($e));
        }
    }

    public function storeJadwal(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'karyawan_id' => ['required', 'integer', 'exists:karyawan,karyawan_id'],
            'shift_id' => ['required', 'integer', 'exists:master_shift,shift_id'],
            'tanggal_kerja' => ['required', 'date'],
        ]);

        $shift = MasterShift::findOrFail($data['shift_id']);
        $mulai = Carbon::parse($data['tanggal_kerja'] . ' ' . $shift->jam_masuk);
        $selesai = Carbon::parse($data['tanggal_kerja'] . ' ' . $shift->jam_pulang);

        if ($shift->lintas_hari) {
            $selesai->addDay();
        }

        try {
            JadwalShift::create([
                'karyawan_id' => $data['karyawan_id'],
                'shift_id' => $shift->shift_id,
                'tanggal_kerja' => $data['tanggal_kerja'],
                'waktu_mulai_rencana' => $mulai,
                'waktu_selesai_rencana' => $selesai,
                'status_kehadiran' => 'TERJADWAL',
            ]);

            return back()->with('success', 'Jadwal shift berhasil ditetapkan.');
        } catch (QueryException $e) {
            return back()->withInput()->with('error', DatabaseErrorParser::message($e));
        }
    }

    public function storeWeeklyPattern(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'karyawan_id' => ['required', 'integer', 'exists:karyawan,karyawan_id'],
            'tanggal_mulai' => ['required', 'date'],
            'tanggal_selesai' => ['required', 'date', 'after_or_equal:tanggal_mulai'],
            'hari' => ['required', 'array'],
            'hari.*' => ['nullable', 'integer', 'exists:master_shift,shift_id'],
        ]);

        $karyawanId = (int) $data['karyawan_id'];
        $shiftsById = MasterShift::all()->keyBy('shift_id');
        $pola = [];

        for ($day = 1; $day <= 7; $day++) {
            $shiftVal = $data['hari'][$day] ?? null;
            $pola[$day] = $shiftVal !== null && $shiftVal !== '' ? (int) $shiftVal : null;
        }

        $created = 0;
        $skipped = 0;

        try {
            DB::transaction(function () use ($karyawanId, $pola, $data, $shiftsById, &$created, &$skipped) {
                foreach ($pola as $hariIso => $shiftId) {
                    PolaJadwalKaryawan::updateOrCreate(
                        ['karyawan_id' => $karyawanId, 'hari_iso' => $hariIso],
                        ['shift_id' => $shiftId]
                    );
                }

                $hariLibur = MasterHariLibur::whereBetween('tanggal', [$data['tanggal_mulai'], $data['tanggal_selesai']])
                    ->pluck('tanggal')
                    ->map(fn ($d) => Carbon::parse($d)->toDateString())
                    ->all();

                $period = CarbonPeriod::create($data['tanggal_mulai'], $data['tanggal_selesai']);
                foreach ($period as $date) {
                    if (in_array($date->toDateString(), $hariLibur, true)) {
                        $skipped++;
                        continue;
                    }

                    $hariIso = $date->dayOfWeekIso;
                    $shiftId = $pola[$hariIso] ?? null;

                    if ($shiftId === null || ! $shiftsById->has($shiftId)) {
                        continue;
                    }

                    $exists = JadwalShift::where('karyawan_id', $karyawanId)
                        ->whereDate('tanggal_kerja', $date->toDateString())
                        ->exists();

                    if ($exists) {
                        $skipped++;
                        continue;
                    }

                    $shift = $shiftsById->get($shiftId);
                    $mulai = Carbon::parse($date->toDateString() . ' ' . $shift->jam_masuk);
                    $selesai = Carbon::parse($date->toDateString() . ' ' . $shift->jam_pulang);
                    if ($shift->lintas_hari) {
                        $selesai->addDay();
                    }

                    JadwalShift::create([
                        'karyawan_id' => $karyawanId,
                        'shift_id' => $shift->shift_id,
                        'tanggal_kerja' => $date->toDateString(),
                        'waktu_mulai_rencana' => $mulai,
                        'waktu_selesai_rencana' => $selesai,
                        'status_kehadiran' => 'TERJADWAL',
                    ]);
                    $created++;
                }
            });

            return redirect()
                ->route('master.shift.index', ['pola_karyawan_id' => $karyawanId])
                ->with('success', "Pola mingguan disimpan. {$created} jadwal baru dibuat ({$skipped} tanggal sudah terisi dilewati).");
        } catch (QueryException $e) {
            return back()->withInput()->with('error', DatabaseErrorParser::message($e));
        }
    }

    public function destroyJadwal(JadwalShift $jadwal): RedirectResponse
    {
        try {
            $jadwal->delete();

            return back()->with('success', 'Jadwal shift berhasil dihapus.');
        } catch (QueryException $e) {
            return back()->with('error', DatabaseErrorParser::message($e));
        }
    }
}
