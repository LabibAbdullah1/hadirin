<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\MasterHariLibur;
use App\Support\DatabaseErrorParser;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HariLiburController extends Controller
{
    public function index(): View
    {
        $liburs = MasterHariLibur::orderBy('tanggal')->paginate(15);

        return view('master.hari-libur.index', compact('liburs'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'tanggal' => ['required', 'date'],
            'nama_libur' => ['required', 'string', 'max:120'],
            'is_cuti_bersama' => ['nullable', 'boolean'],
        ]);

        try {
            MasterHariLibur::create([
                'tanggal' => $data['tanggal'],
                'nama_libur' => trim($data['nama_libur']),
                'is_cuti_bersama' => $request->boolean('is_cuti_bersama'),
            ]);

            return back()->with('success', "Hari libur {$data['nama_libur']} berhasil ditambahkan.");
        } catch (QueryException $e) {
            return back()->withInput()->with('error', DatabaseErrorParser::message($e));
        }
    }

    public function destroy(MasterHariLibur $hariLibur): RedirectResponse
    {
        $hariLibur->delete();

        return back()->with('success', 'Hari libur berhasil dihapus.');
    }
}
