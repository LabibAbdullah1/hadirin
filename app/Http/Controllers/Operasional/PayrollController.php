<?php

namespace App\Http\Controllers\Operasional;

use App\Http\Controllers\Controller;
use App\Mail\SlipGajiMail;
use App\Models\PeriodeGaji;
use App\Models\SlipGaji;
use App\Support\DatabaseErrorParser;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PayrollController extends Controller
{
    use AuthorizesRequests;

    public function index(Request $request): View
    {
        $user = $request->user();
        $periodes = PeriodeGaji::orderByDesc('kode_periode')->get();
        $selectedKode = $request->query('periode', $periodes->first()?->kode_periode);
        $selectedPeriode = $periodes->firstWhere('kode_periode', $selectedKode);

        $slips = SlipGaji::with(['karyawan.unit', 'karyawan.jabatan', 'periode'])
            ->when($selectedPeriode, fn ($q) => $q->where('periode_id', $selectedPeriode->periode_id))
            ->when(! $user->isHrAdmin(), fn ($q) => $q->where('karyawan_id', $user->karyawan_id))
            ->orderByDesc('gaji_bersih')
            ->paginate(15)
            ->withQueryString();

        return view('operasional.payroll.index', compact('user', 'periodes', 'selectedPeriode', 'slips'));
    }

    public function storePeriode(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'kode_periode' => ['required', 'regex:/^\d{4}-\d{2}$/'],
            'tanggal_awal' => ['required', 'date'],
            'tanggal_akhir' => ['required', 'date', 'after_or_equal:tanggal_awal'],
        ]);

        try {
            PeriodeGaji::create([
                'kode_periode' => $data['kode_periode'],
                'tanggal_awal' => $data['tanggal_awal'],
                'tanggal_akhir' => $data['tanggal_akhir'],
                'status_periode' => 'DRAFT',
            ]);

            return redirect()->route('payroll.index', ['periode' => $data['kode_periode']])
                ->with('success', "Periode gaji {$data['kode_periode']} berhasil dibuat.");
        } catch (QueryException $e) {
            return back()->withInput()->with('error', DatabaseErrorParser::message($e));
        }
    }

    public function proses(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'kode_periode' => ['required', 'string', 'size:7'],
            'jeda_detik' => ['nullable', 'integer', 'min:0', 'max:15'],
        ]);

        $userId = $request->user()->user_id;
        $jeda = (int) ($data['jeda_detik'] ?? 0);

        try {
            if ($jeda > 0) {
                DB::statement('CALL sp_proses_penggajian_core(?, ?, ?)', [
                    $data['kode_periode'],
                    $userId,
                    $jeda,
                ]);
            } else {
                DB::statement('CALL sp_proses_penggajian_periode(?, ?)', [
                    $data['kode_periode'],
                    $userId,
                ]);
            }

            return redirect()->route('payroll.index', ['periode' => $data['kode_periode']])
                ->with('success', "Penggajian periode {$data['kode_periode']} berhasil difinalisasi.");
        } catch (QueryException $e) {
            return back()->with('error', DatabaseErrorParser::message($e));
        }
    }

    public function showSlip(SlipGaji $slipGaji): View
    {
        $this->authorize('view', $slipGaji);

        $slipGaji->load(['periode', 'karyawan.unit', 'karyawan.jabatan', 'karyawan.ptkp', 'details.komponen']);

        return view('operasional.payroll.slip', compact('slipGaji'));
    }

    public function downloadPdf(SlipGaji $slipGaji): Response
    {
        $this->authorize('view', $slipGaji);

        $slipGaji->load(['periode', 'karyawan.unit', 'karyawan.jabatan', 'karyawan.ptkp', 'details.komponen']);
        $filename = "slip-gaji-{$slipGaji->periode->kode_periode}-{$slipGaji->karyawan->nik_karyawan}.pdf";

        return Pdf::loadView('operasional.payroll.slip-pdf', compact('slipGaji'))->download($filename);
    }

    public function exportBankCsv(PeriodeGaji $periode): StreamedResponse
    {
        $slips = SlipGaji::with('karyawan')
            ->where('periode_id', $periode->periode_id)
            ->orderBy('karyawan_id')
            ->get();

        $filename = "transfer-bank-payroll-{$periode->kode_periode}.csv";

        return response()->streamDownload(function () use ($slips, $periode) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['NIK', 'Nama Karyawan', 'Nomor Rekening', 'Nominal Transfer (Rp)', 'Keterangan']);

            foreach ($slips as $slip) {
                fputcsv($out, [
                    $slip->karyawan->nik_karyawan,
                    $slip->karyawan->nama_lengkap,
                    $slip->karyawan->no_rekening,
                    number_format((float) $slip->gaji_bersih, 2, '.', ''),
                    "Gaji Periode {$periode->kode_periode}",
                ]);
            }

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function sendEmail(SlipGaji $slipGaji): RedirectResponse
    {
        $slipGaji->load(['periode', 'karyawan.unit', 'karyawan.jabatan', 'details.komponen']);

        if (! $slipGaji->karyawan?->email_kantor) {
            return back()->with('error', 'Email kantor karyawan tidak tersedia.');
        }

        Mail::to($slipGaji->karyawan->email_kantor)->queue(new SlipGajiMail($slipGaji));

        return back()->with('success', "Slip gaji {$slipGaji->periode->kode_periode} masuk antrian pengiriman ke {$slipGaji->karyawan->email_kantor}.");
    }

    public function sendBatchEmail(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'kode_periode' => ['required', 'string', 'size:7'],
        ]);

        $periode = PeriodeGaji::where('kode_periode', $data['kode_periode'])->first();
        if (! $periode) {
            return back()->with('error', 'Periode penggajian tidak ditemukan.');
        }

        $slips = SlipGaji::with(['periode', 'karyawan.unit', 'karyawan.jabatan', 'details.komponen'])
            ->where('periode_id', $periode->periode_id)
            ->get();

        if ($slips->isEmpty()) {
            return back()->with('error', 'Belum ada slip gaji yang dapat dikirim pada periode ini.');
        }

        $queued = 0;
        foreach ($slips as $slip) {
            if ($slip->karyawan?->email_kantor) {
                Mail::to($slip->karyawan->email_kantor)->queue(new SlipGajiMail($slip));
                $queued++;
            }
        }

        return back()->with('success', "{$queued} slip gaji periode {$periode->kode_periode} masuk antrian pengiriman email (Queue).");
    }
}
