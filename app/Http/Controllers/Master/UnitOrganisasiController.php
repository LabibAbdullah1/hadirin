<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\UnitOrganisasi;
use App\Support\DatabaseErrorParser;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UnitOrganisasiController extends Controller
{
    public function index(): View
    {
        $units = UnitOrganisasi::with('parent')
            ->withCount('karyawan')
            ->orderByRaw("FIELD(tingkat, 'DIREKTORAT', 'DIVISI', 'DEPARTEMEN', 'SEKSI')")
            ->orderBy('kode_unit')
            ->get();

        $tree = $units->whereNull('parent_id')->values();
        $byParent = $units->groupBy('parent_id');

        return view('master.unit.index', compact('units', 'tree', 'byParent'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'parent_id' => ['nullable', 'integer', 'exists:unit_organisasi,unit_id'],
            'kode_unit' => ['required', 'string', 'max:20'],
            'nama_unit' => ['required', 'string', 'max:100'],
            'tingkat' => ['required', 'in:DIREKTORAT,DIVISI,DEPARTEMEN,SEKSI'],
        ]);

        try {
            UnitOrganisasi::create([
                'parent_id' => $data['parent_id'] ?: null,
                'kode_unit' => strtoupper(trim($data['kode_unit'])),
                'nama_unit' => trim($data['nama_unit']),
                'tingkat' => $data['tingkat'],
                'status_aktif' => 1,
            ]);

            return back()->with('success', 'Unit organisasi berhasil ditambahkan.');
        } catch (QueryException $e) {
            return back()->withInput()->with('error', DatabaseErrorParser::message($e));
        }
    }

    public function update(Request $request, UnitOrganisasi $unit): RedirectResponse
    {
        $data = $request->validate([
            'nama_unit' => ['required', 'string', 'max:100'],
            'status_aktif' => ['required', 'boolean'],
        ]);

        try {
            $unit->update($data);

            return back()->with('success', 'Unit organisasi berhasil diperbarui.');
        } catch (QueryException $e) {
            return back()->with('error', DatabaseErrorParser::message($e));
        }
    }

    public function destroy(UnitOrganisasi $unit): RedirectResponse
    {
        try {
            $unit->delete();

            return back()->with('success', 'Unit organisasi berhasil dihapus.');
        } catch (QueryException $e) {
            return back()->with('error', DatabaseErrorParser::message($e));
        }
    }
}
