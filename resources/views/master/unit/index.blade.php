<x-layouts.app title="Unit Organisasi">
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        <div class="lg:col-span-1">
            <x-card>
                <h2 class="text-base font-bold text-[#3c3c3c]">Tambah unit organisasi</h2>
                <p class="mt-1 text-xs text-[#777777]">Urutan wajib: Direktorat -> Divisi -> Departemen -> Seksi (dijaga trigger database).</p>

                <form method="POST" action="{{ route('master.unit.store') }}" class="mt-4 space-y-4">
                    @csrf
                    <div>
                        <label class="mb-1.5 block text-xs font-semibold text-[#3c3c3c]">Tingkat unit</label>
                        <x-select name="tingkat"
                                  :selected="old('tingkat', 'DIREKTORAT')"
                                  :options="['DIREKTORAT' => 'DIREKTORAT', 'DIVISI' => 'DIVISI', 'DEPARTEMEN' => 'DEPARTEMEN', 'SEKSI' => 'SEKSI']" />
                    </div>

                    <div>
                        <label class="mb-1.5 block text-xs font-semibold text-[#3c3c3c]">Unit induk</label>
                        @php
                            $parentOptions = ['' => 'Tidak ada induk (khusus Direktorat)'];
                            foreach ($units as $u) {
                                $parentOptions[$u->unit_id] = "[{$u->tingkat}] {$u->kode_unit} - {$u->nama_unit}";
                            }
                        @endphp
                        <x-select name="parent_id" :selected="old('parent_id', '')" :options="$parentOptions" />
                    </div>

                    <div>
                        <label for="kode_unit" class="mb-1.5 block text-xs font-semibold text-[#3c3c3c]">Kode unit</label>
                        <input id="kode_unit" name="kode_unit" type="text" value="{{ old('kode_unit') }}" required maxlength="20"
                               class="min-h-[44px] w-full rounded-[10px] border-2 border-[#e5e5e5] px-3 text-sm font-mono uppercase" placeholder="SEK-ASM3">
                    </div>

                    <div>
                        <label for="nama_unit" class="mb-1.5 block text-xs font-semibold text-[#3c3c3c]">Nama unit</label>
                        <input id="nama_unit" name="nama_unit" type="text" value="{{ old('nama_unit') }}" required maxlength="100"
                               class="min-h-[44px] w-full rounded-[10px] border-2 border-[#e5e5e5] px-3 text-sm" placeholder="Seksi Line Perakitan C">
                    </div>

                    <x-button type="submit" variant="primary" class="w-full">
                        Simpan unit
                    </x-button>
                </form>
            </x-card>
        </div>

        <div class="space-y-3 lg:col-span-2">
            <h2 class="text-base font-bold text-[#3c3c3c]">Pohon hierarki 4 tingkat</h2>
            @foreach ($tree as $root)
                @include('master.unit._node', ['node' => $root, 'byParent' => $byParent])
            @endforeach
        </div>
    </div>
</x-layouts.app>
