<x-layouts.app title="Jabatan & Referensi Pajak">
    <div class="space-y-6" x-data="{
        editModal: false,
        editUrl: '',
        form: { unit_id: '', nama_jabatan: '', level_jabatan: 1, gaji_min: 0, gaji_max: 0, tunjangan_jabatan: 0 },
        openEdit(url, data) {
            this.editUrl = url;
            this.form = { ...data, unit_id: data.unit_id ?? '' };
            this.editModal = true;
        }
    }">
        <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
            <x-card class="lg:col-span-1">
                <h2 class="text-base font-bold text-[#3c3c3c]">Tambah jabatan</h2>
                <p class="mt-1 text-xs text-[#777777]">Rentang gaji menjadi batas validasi trigger pada data karyawan.</p>

                <form method="POST" action="{{ route('master.jabatan.store') }}" class="mt-4 space-y-3.5">
                    @csrf
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div>
                            <label for="kode_jabatan" class="mb-1 block text-xs font-semibold">Kode</label>
                            <input id="kode_jabatan" name="kode_jabatan" type="text" value="{{ old('kode_jabatan') }}" required class="min-h-[44px] w-full rounded-[10px] border-2 border-[#e5e5e5] px-3 text-sm font-mono uppercase" placeholder="JAB-ENG">
                        </div>
                        <div>
                            <label for="level_jabatan" class="mb-1 block text-xs font-semibold">Level</label>
                            <input id="level_jabatan" name="level_jabatan" type="number" min="1" max="10" value="{{ old('level_jabatan', 2) }}" required class="min-h-[44px] w-full rounded-[10px] border-2 border-[#e5e5e5] px-3 text-sm tabular-nums">
                        </div>
                    </div>

                    <div>
                        <label for="nama_jabatan" class="mb-1 block text-xs font-semibold">Nama jabatan</label>
                        <input id="nama_jabatan" name="nama_jabatan" type="text" value="{{ old('nama_jabatan') }}" required class="min-h-[44px] w-full rounded-[10px] border-2 border-[#e5e5e5] px-3 text-sm">
                    </div>

                    @php
                        $unitJabatanOpts = ['' => 'Lintas unit / umum'] + $units->mapWithKeys(fn ($u) => [$u->unit_id => "{$u->kode_unit} - {$u->nama_unit}"])->all();
                    @endphp
                    <div>
                        <label class="mb-1 block text-xs font-semibold">Unit organisasi (opsional)</label>
                        <x-select name="unit_id" :selected="old('unit_id', '')" :options="$unitJabatanOpts" />
                    </div>

                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div>
                            <label for="gaji_min" class="mb-1 block text-xs font-semibold">Gaji minimum</label>
                            <input id="gaji_min" name="gaji_min" type="number" min="1" value="{{ old('gaji_min') }}" required class="min-h-[44px] w-full rounded-[10px] border-2 border-[#e5e5e5] px-3 text-sm font-mono tabular-nums">
                        </div>
                        <div>
                            <label for="gaji_max" class="mb-1 block text-xs font-semibold">Gaji maksimum</label>
                            <input id="gaji_max" name="gaji_max" type="number" min="1" value="{{ old('gaji_max') }}" required class="min-h-[44px] w-full rounded-[10px] border-2 border-[#e5e5e5] px-3 text-sm font-mono tabular-nums">
                        </div>
                    </div>

                    <div>
                        <label for="tunjangan_jabatan" class="mb-1 block text-xs font-semibold">Tunjangan jabatan</label>
                        <input id="tunjangan_jabatan" name="tunjangan_jabatan" type="number" min="0" value="{{ old('tunjangan_jabatan', 0) }}" required class="min-h-[44px] w-full rounded-[10px] border-2 border-[#e5e5e5] px-3 text-sm font-mono tabular-nums">
                    </div>

                    <x-button type="submit" variant="primary" class="w-full">Simpan jabatan</x-button>
                </form>
            </x-card>

            <x-card padding="p-4 sm:p-5" class="lg:col-span-2">
                <h2 class="mb-4 text-base font-bold text-[#3c3c3c]">Daftar jabatan & rentang gaji</h2>

                <!-- Reflow Kartu Mobile -->
                <div class="space-y-3 md:hidden">
                    @foreach ($jabatans as $jab)
                        <div class="rounded-[12px] border-2 border-[#e5e5e5] bg-[#f7f7f7] p-4 space-y-2.5">
                            <div class="flex items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <span class="font-mono text-xs font-semibold text-[#525252]">{{ $jab->kode_jabatan }}</span>
                                    <p class="text-sm font-bold text-[#3c3c3c]">{{ $jab->nama_jabatan }}</p>
                                    <p class="text-xs text-[#777777]">Level {{ $jab->level_jabatan }} · {{ $jab->karyawan_count }} karyawan · {{ $jab->unit?->nama_unit ?? 'Lintas unit' }}</p>
                                </div>
                            </div>
                            <div class="rounded-[8px] border border-[#e5e5e5] bg-white p-2.5 text-xs space-y-1">
                                <div class="flex justify-between">
                                    <span class="text-[#777777]">Rentang gaji</span>
                                    <span class="font-mono font-semibold tabular-nums">Rp {{ number_format((float) $jab->gaji_min, 0, ',', '.') }} – {{ number_format((float) $jab->gaji_max, 0, ',', '.') }}</span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="text-[#777777]">Tunjangan</span>
                                    <span class="font-mono font-semibold tabular-nums">Rp {{ number_format((float) $jab->tunjangan_jabatan, 0, ',', '.') }}</span>
                                </div>
                            </div>
                            <div class="grid grid-cols-2 gap-2 pt-1">
                                <button type="button"
                                        @click="openEdit({{ Js::from(route('master.jabatan.update', $jab)) }}, {{ Js::from([
                                            'unit_id' => $jab->unit_id,
                                            'nama_jabatan' => $jab->nama_jabatan,
                                            'level_jabatan' => (int) $jab->level_jabatan,
                                            'gaji_min' => (int) $jab->gaji_min,
                                            'gaji_max' => (int) $jab->gaji_max,
                                            'tunjangan_jabatan' => (int) $jab->tunjangan_jabatan,
                                        ]) }})"
                                        class="inline-flex min-h-[44px] items-center justify-center rounded-[10px] border-2 border-[#e5e5e5] bg-white px-3 text-xs font-semibold text-[#0369a1]">
                                    Edit
                                </button>
                                <form method="POST" action="{{ route('master.jabatan.destroy', $jab) }}"
                                      @submit.prevent="$dispatch('open-confirm', {
                                          form: $el,
                                          title: 'Hapus jabatan',
                                          message: {{ Js::from("Jabatan {$jab->nama_jabatan} akan dihapus jika belum digunakan karyawan.") }},
                                          confirmText: 'Ya, hapus jabatan'
                                      })">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="inline-flex min-h-[44px] w-full items-center justify-center rounded-[10px] border-2 border-[#e5e5e5] bg-white px-3 text-xs font-semibold text-[#b91c1c]">Hapus</button>
                                </form>
                            </div>
                        </div>
                    @endforeach
                </div>

                <!-- Tabel Desktop -->
                <div class="hidden overflow-x-auto md:block">
                    <table class="w-full min-w-[680px] text-left text-sm">
                        <thead>
                            <tr class="border-b-2 border-[#e5e5e5] text-xs font-semibold text-[#525252]">
                                <th class="pb-3 pr-3">Kode</th>
                                <th class="pb-3 pr-3">Jabatan</th>
                                <th class="pb-3 pr-3 text-right">Rentang gaji</th>
                                <th class="pb-3 pr-3 text-right">Tunjangan</th>
                                <th class="pb-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#e5e5e5]">
                            @foreach ($jabatans as $jab)
                                <tr>
                                    <td class="py-3 pr-3 font-mono text-xs font-semibold">{{ $jab->kode_jabatan }}</td>
                                    <td class="py-3 pr-3">
                                        <p class="font-semibold text-[#3c3c3c]">{{ $jab->nama_jabatan }}</p>
                                        <p class="text-xs text-[#777777]">Level {{ $jab->level_jabatan }} · {{ $jab->karyawan_count }} karyawan · {{ $jab->unit?->nama_unit ?? 'Lintas unit' }}</p>
                                    </td>
                                    <td class="py-3 pr-3 text-right font-mono text-xs tabular-nums">
                                        Rp {{ number_format((float) $jab->gaji_min, 0, ',', '.') }} – {{ number_format((float) $jab->gaji_max, 0, ',', '.') }}
                                    </td>
                                    <td class="py-3 pr-3 text-right font-mono text-xs tabular-nums">
                                        Rp {{ number_format((float) $jab->tunjangan_jabatan, 0, ',', '.') }}
                                    </td>
                                    <td class="py-3 text-right">
                                        <div class="inline-flex gap-1.5">
                                            <button type="button"
                                                    @click="openEdit({{ Js::from(route('master.jabatan.update', $jab)) }}, {{ Js::from([
                                                        'unit_id' => $jab->unit_id,
                                                        'nama_jabatan' => $jab->nama_jabatan,
                                                        'level_jabatan' => (int) $jab->level_jabatan,
                                                        'gaji_min' => (int) $jab->gaji_min,
                                                        'gaji_max' => (int) $jab->gaji_max,
                                                        'tunjangan_jabatan' => (int) $jab->tunjangan_jabatan,
                                                    ]) }})"
                                                    class="inline-flex min-h-[36px] items-center rounded-[8px] border border-[#e5e5e5] px-2.5 text-xs font-semibold text-[#0369a1] hover:border-[#1cb0f6]">
                                                Edit
                                            </button>
                                            <form method="POST" action="{{ route('master.jabatan.destroy', $jab) }}"
                                                  @submit.prevent="$dispatch('open-confirm', {
                                                      form: $el,
                                                      title: 'Hapus jabatan',
                                                      message: {{ Js::from("Jabatan {$jab->nama_jabatan} akan dihapus jika belum digunakan karyawan.") }},
                                                      confirmText: 'Ya, hapus jabatan'
                                                  })">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="inline-flex min-h-[36px] items-center rounded-[8px] border border-[#e5e5e5] px-2.5 text-xs font-semibold text-[#525252] hover:border-[#ff4b4b] hover:text-[#b91c1c]">Hapus</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </x-card>
        </div>

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
            <x-card>
                <h3 class="mb-3 text-sm font-bold text-[#3c3c3c]">Referensi PTKP (data-driven)</h3>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead>
                            <tr class="border-b-2 border-[#e5e5e5] text-xs font-semibold text-[#525252]">
                                <th class="pb-2 pr-3">Kode</th>
                                <th class="pb-2 pr-3">Keterangan</th>
                                <th class="pb-2 text-right">Nilai tahunan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#e5e5e5]">
                            @foreach ($ptkpList as $ptkp)
                                <tr>
                                    <td class="py-2.5 pr-3 font-mono font-semibold">{{ $ptkp->kode_ptkp }}</td>
                                    <td class="py-2.5 pr-3 text-[#525252]">{{ $ptkp->deskripsi }}</td>
                                    <td class="py-2.5 text-right font-mono tabular-nums">Rp {{ number_format((float) $ptkp->nilai_tahunan, 0, ',', '.') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </x-card>

            <x-card>
                <h3 class="mb-3 text-sm font-bold text-[#3c3c3c]">Lapisan tarif progresif PPh 21</h3>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead>
                            <tr class="border-b-2 border-[#e5e5e5] text-xs font-semibold text-[#525252]">
                                <th class="pb-2 pr-3">Lapisan</th>
                                <th class="pb-2 pr-3">Rentang PKP tahunan</th>
                                <th class="pb-2 text-right">Tarif</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#e5e5e5]">
                            @foreach ($tarifList as $t)
                                <tr>
                                    <td class="py-2.5 pr-3 font-semibold">#{{ $t->lapisan_id }}</td>
                                    <td class="py-2.5 pr-3 font-mono text-xs tabular-nums">
                                        Rp {{ number_format((float) $t->batas_bawah, 0, ',', '.') }} –
                                        {{ $t->batas_atas ? 'Rp ' . number_format((float) $t->batas_atas, 0, ',', '.') : 'Tidak terbatas' }}
                                    </td>
                                    <td class="py-2.5 text-right"><x-badge variant="yellow">{{ number_format((float) $t->tarif_persen, 0) }}%</x-badge></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </x-card>
        </div>

        <!-- Modal Edit Jabatan -->
        <div x-show="editModal" x-transition.opacity class="fixed inset-0 z-50 flex items-end justify-center p-0 sm:items-center sm:p-4" style="display: none;">
            <div class="fixed inset-0 bg-[#3c3c3c]/40" @click="editModal = false"></div>
            <div class="relative z-10 max-h-[90dvh] w-full max-w-md overflow-y-auto rounded-t-[18px] border-2 border-[#e5e5e5] bg-white p-4 pb-[calc(1.25rem+env(safe-area-inset-bottom))] sm:rounded-[14px] sm:p-6">
                <div class="mb-4 flex items-center justify-between">
                    <h3 class="text-base font-bold text-[#3c3c3c]">Ubah data jabatan</h3>
                    <button type="button" @click="editModal = false" class="flex min-h-[44px] min-w-[44px] items-center justify-center rounded-[10px] text-[#525252] hover:bg-[#f7f7f7]" aria-label="Tutup modal">
                        <x-icon name="x" class="h-4 w-4" />
                    </button>
                </div>

                <form method="POST" :action="editUrl" class="space-y-3.5">
                    @csrf
                    @method('PUT')
                    <div>
                        <label class="mb-1 block text-xs font-semibold">Nama jabatan</label>
                        <input name="nama_jabatan" type="text" x-model="form.nama_jabatan" required class="min-h-[44px] w-full rounded-[10px] border-2 border-[#e5e5e5] px-3 text-sm">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold">Unit organisasi (opsional)</label>
                        <x-select name="unit_id" alpineModel="form.unit_id" :options="$unitJabatanOpts" />
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold">Level jabatan</label>
                        <input name="level_jabatan" type="number" min="1" max="10" x-model="form.level_jabatan" required class="min-h-[44px] w-full rounded-[10px] border-2 border-[#e5e5e5] px-3 text-sm tabular-nums">
                    </div>
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div>
                            <label class="mb-1 block text-xs font-semibold">Gaji minimum</label>
                            <input name="gaji_min" type="number" min="1" x-model="form.gaji_min" required class="min-h-[44px] w-full rounded-[10px] border-2 border-[#e5e5e5] px-3 text-sm font-mono tabular-nums">
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold">Gaji maksimum</label>
                            <input name="gaji_max" type="number" min="1" x-model="form.gaji_max" required class="min-h-[44px] w-full rounded-[10px] border-2 border-[#e5e5e5] px-3 text-sm font-mono tabular-nums">
                        </div>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold">Tunjangan jabatan</label>
                        <input name="tunjangan_jabatan" type="number" min="0" x-model="form.tunjangan_jabatan" required class="min-h-[44px] w-full rounded-[10px] border-2 border-[#e5e5e5] px-3 text-sm font-mono tabular-nums">
                    </div>
                    <div class="mt-2 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                        <x-button type="button" variant="secondary" class="w-full sm:w-auto" @click="editModal = false">Batal</x-button>
                        <x-button type="submit" variant="primary" class="w-full sm:w-auto">Simpan perubahan</x-button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-layouts.app>
