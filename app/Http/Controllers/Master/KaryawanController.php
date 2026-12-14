<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\Jabatan;
use App\Models\JadwalShift;
use App\Models\Karyawan;
use App\Models\MasterPtkp;
use App\Models\PengajuanCuti;
use App\Models\PenggunaSistem;
use App\Models\SaldoCuti;
use App\Models\SlipGaji;
use App\Models\UnitOrganisasi;
use App\Support\DatabaseErrorParser;
use App\Support\QrBadgeService;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class KaryawanController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $unitId = $request->query('unit_id');
        $status = $request->query('status');

        $karyawans = Karyawan::with(['unit', 'jabatan', 'ptkp', 'akun'])
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('nama_lengkap', 'like', "%{$search}%")
                        ->orWhere('nik_karyawan', 'like', "%{$search}%")
                        ->orWhere('email_kantor', 'like', "%{$search}%");
                });
            })
            ->when($unitId, fn ($q) => $q->where('unit_id', $unitId))
            ->when($status, fn ($q) => $q->where('status_karyawan', $status))
            ->orderBy('nik_karyawan')
            ->paginate(12)
            ->withQueryString();

        $units = UnitOrganisasi::where('status_aktif', 1)->orderBy('kode_unit')->get();
        $jabatans = Jabatan::with('unit')->orderByDesc('level_jabatan')->get();
        $ptkps = MasterPtkp::orderBy('nilai_tahunan')->get();
        $nextNik = $this->generateNextNik();

        return view('master.karyawan.index', compact('karyawans', 'units', 'jabatans', 'ptkps', 'search', 'unitId', 'status', 'nextNik'));
    }

    public function show(Request $request, Karyawan $karyawan): View
    {
        return $this->renderProfile($request->user(), $karyawan);
    }

    public function selfProfile(Request $request): View
    {
        $user = $request->user();
        $karyawan = Karyawan::findOrFail($user->karyawan_id);

        return $this->renderProfile($user, $karyawan);
    }

    private function renderProfile(PenggunaSistem $viewer, Karyawan $karyawan): View
    {
        $karyawan->load(['unit', 'jabatan', 'ptkp', 'akun', 'polaJadwal.shift']);

        $saldoCuti = SaldoCuti::where('karyawan_id', $karyawan->karyawan_id)
            ->orderByDesc('tahun')
            ->first();

        $bulanIni = now()->format('Y-m');
        $absensiBulanIni = JadwalShift::with(['shift', 'absensi'])
            ->where('karyawan_id', $karyawan->karyawan_id)
            ->where('tanggal_kerja', 'like', "{$bulanIni}%")
            ->orderByDesc('tanggal_kerja')
            ->get();

        $cutiTerbaru = PengajuanCuti::with('jenisCuti')
            ->where('karyawan_id', $karyawan->karyawan_id)
            ->orderByDesc('created_at')
            ->limit(5)
            ->get();

        $slipTerbaru = SlipGaji::with('periode')
            ->where('karyawan_id', $karyawan->karyawan_id)
            ->orderByDesc('slip_id')
            ->limit(6)
            ->get();

        $qrSvg = QrBadgeService::pngDataUri($karyawan);

        return view('master.karyawan.show', compact(
            'viewer',
            'karyawan',
            'saldoCuti',
            'absensiBulanIni',
            'cutiTerbaru',
            'slipTerbaru',
            'qrSvg'
        ));
    }

    private function generateNextNik(): string
    {
        $tahun = date('Y');
        $prefix = "EMP-{$tahun}-";

        $lastNik = Karyawan::where('nik_karyawan', 'like', "{$prefix}%")
            ->orderByDesc('nik_karyawan')
            ->value('nik_karyawan');

        $nextNumber = 1;
        if ($lastNik && preg_match('/(\d+)$/', $lastNik, $m)) {
            $nextNumber = ((int) $m[1]) + 1;
        } else {
            $nextNumber = ((int) Karyawan::max('karyawan_id')) + 1;
        }

        return $prefix . str_pad((string) $nextNumber, 4, '0', STR_PAD_LEFT);
    }

    public function store(Request $request): RedirectResponse
    {
        $rules = [
            'nik_karyawan' => ['nullable', 'string', 'max:20'],
            'no_ktp' => ['required', 'string', 'size:16'],
            'npwp' => ['nullable', 'string', 'max:20'],
            'no_rekening' => ['required', 'string', 'max:30'],
            'nama_lengkap' => ['required', 'string', 'max:120'],
            'jenis_kelamin' => ['required', 'in:L,P'],
            'email_kantor' => ['required', 'email', 'max:120'],
            'no_hp' => ['required', 'string', 'max:20'],
            'unit_id' => ['required', 'integer', 'exists:unit_organisasi,unit_id'],
            'jabatan_id' => ['required', 'integer', 'exists:jabatan,jabatan_id'],
            'kode_ptkp' => ['required', 'string', 'exists:master_ptkp,kode_ptkp'],
            'tanggal_masuk' => ['required', 'date'],
            'gaji_pokok' => ['required', 'numeric', 'min:1'],
            'buat_akun' => ['nullable', 'boolean'],
        ];

        if ($request->boolean('buat_akun')) {
            $rules['username'] = ['required', 'string', 'max:50', 'alpha_dash', 'unique:pengguna_sistem,username'];
            $rules['password'] = ['required', 'string', Password::min(8)->letters()->numbers()];
            $rules['peran'] = ['required', 'in:KARYAWAN,MANAJER_UNIT,HR_ADMIN'];
        }

        $data = $request->validate($rules);
        if (blank($data['nik_karyawan'] ?? null)) {
            $data['nik_karyawan'] = $this->generateNextNik();
        }

        try {
            $karyawan = DB::transaction(function () use ($data, $request) {
                $karyawanData = collect($data)->except(['buat_akun', 'username', 'password', 'peran'])->all();
                $karyawanData['status_karyawan'] = 'AKTIF';

                $karyawan = Karyawan::create($karyawanData);

                SaldoCuti::firstOrCreate(
                    ['karyawan_id' => $karyawan->karyawan_id, 'tahun' => (int) date('Y')],
                    ['kuota_awal' => 12, 'kuota_terpakai' => 0, 'sisa_kuota' => 12]
                );

                if ($request->boolean('buat_akun')) {
                    PenggunaSistem::create([
                        'karyawan_id' => $karyawan->karyawan_id,
                        'username' => strtolower(trim($data['username'])),
                        'password_hash' => Hash::make($data['password']),
                        'peran' => $data['peran'],
                        'is_active' => 1,
                    ]);
                }

                return $karyawan;
            });

            $pesan = $request->boolean('buat_akun')
                ? "Karyawan {$karyawan->nama_lengkap} dan akun login ({$data['username']}) berhasil dibuat."
                : "Karyawan {$karyawan->nama_lengkap} berhasil ditambahkan.";

            return back()->with('success', $pesan);
        } catch (QueryException $e) {
            return back()->withInput()->with('error', DatabaseErrorParser::message($e));
        }
    }

    public function update(Request $request, Karyawan $karyawan): RedirectResponse
    {
        $data = $request->validate([
            'nama_lengkap' => ['required', 'string', 'max:120'],
            'no_hp' => ['required', 'string', 'max:20'],
            'no_rekening' => ['required', 'string', 'max:30'],
            'unit_id' => ['required', 'integer', 'exists:unit_organisasi,unit_id'],
            'jabatan_id' => ['required', 'integer', 'exists:jabatan,jabatan_id'],
            'kode_ptkp' => ['required', 'string', 'exists:master_ptkp,kode_ptkp'],
            'tanggal_masuk' => ['required', 'date'],
            'status_karyawan' => ['required', 'in:AKTIF,CUTI_PANJANG,NONAKTIF'],
            'gaji_pokok' => ['required', 'numeric', 'min:1'],
        ]);

        try {
            DB::transaction(function () use ($karyawan, $data) {
                if ($data['status_karyawan'] === 'NONAKTIF' && $karyawan->tanggal_keluar === null) {
                    $data['tanggal_keluar'] = now()->toDateString();
                } elseif ($data['status_karyawan'] === 'AKTIF') {
                    $data['tanggal_keluar'] = null;
                }

                $karyawan->update($data);

                if ($karyawan->akun) {
                    $karyawan->akun->update([
                        'is_active' => $data['status_karyawan'] !== 'NONAKTIF' ? 1 : 0,
                    ]);
                }
            });

            return back()->with('success', "Data {$karyawan->nama_lengkap} berhasil diperbarui.");
        } catch (QueryException $e) {
            return back()->with('error', DatabaseErrorParser::message($e));
        }
    }

    public function toggleStatus(Request $request, Karyawan $karyawan): RedirectResponse
    {
        if ((int) $request->user()->karyawan_id === (int) $karyawan->karyawan_id) {
            return back()->with('error', 'Anda tidak dapat menonaktifkan akun Anda sendiri.');
        }

        $nextStatus = $karyawan->status_karyawan === 'NONAKTIF' ? 'AKTIF' : 'NONAKTIF';

        try {
            DB::transaction(function () use ($karyawan, $nextStatus) {
                $karyawan->update([
                    'status_karyawan' => $nextStatus,
                    'tanggal_keluar' => $nextStatus === 'NONAKTIF' ? now()->toDateString() : null,
                ]);

                if ($karyawan->akun) {
                    $karyawan->akun->update([
                        'is_active' => $nextStatus === 'AKTIF' ? 1 : 0,
                    ]);
                }
            });

            $label = $nextStatus === 'NONAKTIF' ? 'dinonaktifkan' : 'diaktifkan kembali';

            return back()->with('success', "Karyawan {$karyawan->nama_lengkap} berhasil {$label}.");
        } catch (QueryException $e) {
            return back()->with('error', DatabaseErrorParser::message($e));
        }
    }

    public function destroy(Request $request, Karyawan $karyawan): RedirectResponse
    {
        if ((int) $request->user()->karyawan_id === (int) $karyawan->karyawan_id) {
            return back()->with('error', 'Anda tidak dapat menghapus data karyawan yang sedang digunakan login.');
        }

        try {
            DB::transaction(function () use ($karyawan) {
                $karyawan->saldoCuti()->where('kuota_terpakai', 0)->delete();
                $karyawan->akun()?->delete();
                $karyawan->delete();
            });

            return back()->with('success', "Karyawan {$karyawan->nama_lengkap} berhasil dihapus.");
        } catch (QueryException $e) {
            return back()->with('error', DatabaseErrorParser::message($e));
        }
    }

    public function storeAkun(Request $request, Karyawan $karyawan): RedirectResponse
    {
        if ($karyawan->akun) {
            return back()->with('error', 'Karyawan ini sudah memiliki akun login.');
        }

        $data = $request->validate([
            'username' => ['required', 'string', 'max:50', 'alpha_dash', 'unique:pengguna_sistem,username'],
            'password' => ['required', 'string', Password::min(8)->letters()->numbers()],
            'peran' => ['required', 'in:KARYAWAN,MANAJER_UNIT,HR_ADMIN'],
        ]);

        try {
            PenggunaSistem::create([
                'karyawan_id' => $karyawan->karyawan_id,
                'username' => strtolower(trim($data['username'])),
                'password_hash' => Hash::make($data['password']),
                'peran' => $data['peran'],
                'is_active' => $karyawan->status_karyawan !== 'NONAKTIF' ? 1 : 0,
            ]);

            return back()->with('success', "Akun login {$data['username']} untuk {$karyawan->nama_lengkap} berhasil dibuat.");
        } catch (QueryException $e) {
            return back()->with('error', DatabaseErrorParser::message($e));
        }
    }

    public function destroyAkun(Request $request, Karyawan $karyawan): RedirectResponse
    {
        if (! $karyawan->akun) {
            return back()->with('error', 'Karyawan ini belum memiliki akun login.');
        }

        if ((int) $request->user()->user_id === (int) $karyawan->akun->user_id) {
            return back()->with('error', 'Anda tidak dapat menghapus akun yang sedang login.');
        }

        $username = $karyawan->akun->username;
        $karyawan->akun->delete();

        return back()->with('success', "Akun login {$username} berhasil dihapus.");
    }
}
