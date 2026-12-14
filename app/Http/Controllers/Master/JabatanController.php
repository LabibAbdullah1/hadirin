<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\Jabatan;
use App\Models\MasterPtkp;
use App\Models\TarifPph21;
use App\Models\UnitOrganisasi;
use App\Support\DatabaseErrorParser;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class JabatanController extends Controller
{
    public function index(): View
    {
        $jabatans = Jabatan::with('unit')
            ->withCount('karyawan')
            ->orderByDesc('level_jabatan')
            ->orderBy('kode_jabatan')
            ->get();

        $units = UnitOrganisasi::where('status_aktif', 1)->orderBy('kode_unit')->get();
        $ptkpList = MasterPtkp::orderBy('nilai_tahunan')->get();
        $tarifList = TarifPph21::orderBy('batas_bawah')->get();

        return view('master.jabatan.index', compact('jabatans', 'units', 'ptkpList', 'tarifList'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'unit_id' => ['nullable', 'integer', 'exists:unit_organisasi,unit_id'],
            'kode_jabatan' => ['required', 'string', 'max:20'],
            'nama_jabatan' => ['required', 'string', 'max:100'],
            'level_jabatan' => ['required', 'integer', 'min:1', 'max:10'],
            'gaji_min' => ['required', 'numeric', 'min:1'],
            'gaji_max' => ['required', 'numeric', 'gte:gaji_min'],
            'tunjangan_jabatan' => ['required', 'numeric', 'min:0'],
        ]);

        try {
            $data['unit_id'] = $data['unit_id'] ?: null;
            $data['kode_jabatan'] = strtoupper(trim($data['kode_jabatan']));
            Jabatan::create($data);

            return back()->with('success', 'Jabatan berhasil ditambahkan.');
        } catch (QueryException $e) {
            return back()->withInput()->with('error', DatabaseErrorParser::message($e));
        }
    }

    public function update(Request $request, Jabatan $jabatan): RedirectResponse
    {
        $data = $request->validate([
            'unit_id' => ['nullable', 'integer', 'exists:unit_organisasi,unit_id'],
            'nama_jabatan' => ['required', 'string', 'max:100'],
            'level_jabatan' => ['required', 'integer', 'min:1', 'max:10'],
            'gaji_min' => ['required', 'numeric', 'min:1'],
            'gaji_max' => ['required', 'numeric', 'gte:gaji_min'],
            'tunjangan_jabatan' => ['required', 'numeric', 'min:0'],
        ]);

        try {
            $data['unit_id'] = $data['unit_id'] ?: null;
            $jabatan->update($data);

            return back()->with('success', 'Data jabatan berhasil diperbarui.');
        } catch (QueryException $e) {
            return back()->with('error', DatabaseErrorParser::message($e));
        }
    }

    public function destroy(Jabatan $jabatan): RedirectResponse
    {
        try {
            $jabatan->delete();

            return back()->with('success', 'Jabatan berhasil dihapus.');
        } catch (QueryException $e) {
            return back()->with('error', DatabaseErrorParser::message($e));
        }
    }
}
