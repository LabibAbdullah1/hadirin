<?php

namespace App\Http\Controllers\Operasional;

use App\Http\Controllers\Controller;
use App\Models\JenisCuti;
use App\Models\Karyawan;
use App\Models\PengajuanCuti;
use App\Models\SaldoCuti;
use App\Support\DatabaseErrorParser;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CutiController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $statusFilter = $request->query('status');

        $jenisCuti = JenisCuti::orderBy('jenis_cuti_id')->get();
        $karyawans = $user->isHrAdmin()
            ? Karyawan::where('status_karyawan', 'AKTIF')->orderBy('nik_karyawan')->get()
            : collect();

        $saldo = $user->karyawan_id
            ? SaldoCuti::where('karyawan_id', $user->karyawan_id)->orderByDesc('tahun')->first()
            : null;

        $pengajuans = PengajuanCuti::with(['karyawan.unit', 'jenisCuti', 'approver'])
            ->when(! $user->isHrAdmin(), fn ($q) => $q->where('karyawan_id', $user->karyawan_id))
            ->when($statusFilter, fn ($q) => $q->where('status_pengajuan', $statusFilter))
            ->orderByRaw("FIELD(status_pengajuan, 'MENUNGGU', 'DISETUJUI', 'DITOLAK', 'DIBATALKAN')")
            ->orderByDesc('created_at')
            ->paginate(12)
            ->withQueryString();

        return view('operasional.cuti.index', compact('user', 'jenisCuti', 'karyawans', 'saldo', 'pengajuans', 'statusFilter'));
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        $data = $request->validate([
            'karyawan_id' => ['nullable', 'integer', 'exists:karyawan,karyawan_id'],
            'jenis_cuti_id' => ['required', 'integer', 'exists:jenis_cuti,jenis_cuti_id'],
            'tanggal_mulai' => ['required', 'date'],
            'tanggal_selesai' => ['required', 'date', 'after_or_equal:tanggal_mulai'],
            'alasan' => ['required', 'string', 'max:500'],
            'lampiran_surat_sakit' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:2048'],
        ]);

        $targetKaryawanId = $user->isHrAdmin() && ! empty($data['karyawan_id'])
            ? (int) $data['karyawan_id']
            : (int) $user->karyawan_id;

        if ($targetKaryawanId <= 0) {
            return back()->with('error', 'Akun pengguna belum terhubung ke data karyawan.');
        }

        // Hitung jumlah hari di server agar saldo cuti tidak bisa dimanipulasi dari input klien.
        $jumlahHari = Carbon::parse($data['tanggal_mulai'])->diffInDays(Carbon::parse($data['tanggal_selesai'])) + 1;
        $jenis = JenisCuti::findOrFail($data['jenis_cuti_id']);
        $isSakit = str_contains(strtoupper($jenis->kode_cuti . ' ' . $jenis->nama_cuti), 'SKT')
            || str_contains(strtoupper($jenis->nama_cuti), 'SAKIT');

        if ($isSakit && $jumlahHari > 1 && ! $request->hasFile('lampiran_surat_sakit')) {
            return back()->withInput()->withErrors([
                'lampiran_surat_sakit' => 'Cuti sakit lebih dari 1 hari wajib melampirkan surat keterangan dokter (PDF/JPG/PNG, maks. 2 MB).',
            ]);
        }

        $lampiranPath = null;
        if ($request->hasFile('lampiran_surat_sakit')) {
            $lampiranPath = $request->file('lampiran_surat_sakit')->store('surat-sakit', 'local');
        }

        try {
            PengajuanCuti::create([
                'karyawan_id' => $targetKaryawanId,
                'jenis_cuti_id' => $data['jenis_cuti_id'],
                'tanggal_mulai' => $data['tanggal_mulai'],
                'tanggal_selesai' => $data['tanggal_selesai'],
                'jumlah_hari' => $jumlahHari,
                'alasan' => trim($data['alasan']),
                'lampiran_surat_sakit' => $lampiranPath,
                'status_pengajuan' => 'MENUNGGU',
            ]);

            return back()->with('success', "Pengajuan cuti selama {$jumlahHari} hari berhasil dikirim.");
        } catch (QueryException $e) {
            if ($lampiranPath) {
                Storage::disk('local')->delete($lampiranPath);
            }

            return back()->withInput()->with('error', DatabaseErrorParser::message($e));
        }
    }

    public function downloadLampiran(Request $request, PengajuanCuti $cuti): StreamedResponse
    {
        $user = $request->user();
        if (! $user->isHrAdmin() && (int) $user->karyawan_id !== (int) $cuti->karyawan_id) {
            abort(403);
        }

        if (! $cuti->lampiran_surat_sakit || ! Storage::disk('local')->exists($cuti->lampiran_surat_sakit)) {
            abort(404, 'Lampiran surat dokter tidak ditemukan.');
        }

        return Storage::disk('local')->download($cuti->lampiran_surat_sakit);
    }

    public function approve(Request $request, PengajuanCuti $cuti): RedirectResponse
    {
        $data = $request->validate([
            'keputusan' => ['required', 'in:DISETUJUI,DITOLAK'],
        ]);

        $approverId = $request->user()->karyawan_id ?? 9;

        try {
            DB::statement('CALL sp_persetujuan_cuti(?, ?, ?)', [
                $cuti->cuti_id,
                $approverId,
                $data['keputusan'],
            ]);

            $label = $data['keputusan'] === 'DISETUJUI' ? 'disetujui' : 'ditolak';

            return back()->with('success', "Pengajuan cuti #{$cuti->cuti_id} telah {$label}.");
        } catch (QueryException $e) {
            return back()->with('error', DatabaseErrorParser::message($e));
        }
    }
}
