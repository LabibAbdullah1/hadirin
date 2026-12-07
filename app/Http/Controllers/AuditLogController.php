<?php

namespace App\Http\Controllers;

use App\Models\LogAktivitasHris;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    public function index(Request $request): View
    {
        $tahun = $request->query('tahun');
        $tabel = $request->query('tabel');
        $aksi = $request->query('aksi');

        $logs = LogAktivitasHris::query()
            ->when($tahun, fn ($q) => $q->where('tahun_log', (int) $tahun))
            ->when($tabel, fn ($q) => $q->where('nama_tabel', $tabel))
            ->when($aksi, fn ($q) => $q->where('aksi', $aksi))
            ->orderByDesc('waktu_log')
            ->paginate(20)
            ->withQueryString();

        $tahuns = LogAktivitasHris::select('tahun_log')->distinct()->orderByDesc('tahun_log')->pluck('tahun_log');
        $tabels = LogAktivitasHris::select('nama_tabel')->distinct()->orderBy('nama_tabel')->pluck('nama_tabel');
        $aksis = ['INSERT', 'UPDATE', 'DELETE', 'PROSES_GAJI', 'EVENT_ALPHA', 'REJECT'];

        return view('audit.index', compact('logs', 'tahuns', 'tabels', 'aksis', 'tahun', 'tabel', 'aksi'));
    }
}
