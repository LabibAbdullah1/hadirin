<x-layouts.app title="Master Hari Libur Nasional">
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        <x-card class="lg:col-span-1">
            <h2 class="text-base font-bold text-[#3c3c3c]">Tambah hari libur</h2>
            <p class="mt-1 text-xs text-[#777777]">Tanggal libur otomatis dilewati saat generate jadwal shift mingguan.</p>

            <form method="POST" action="{{ route('master.hari-libur.store') }}" class="mt-4 space-y-3.5">
                @csrf
                <div>
                    <label for="tanggal" class="mb-1 block text-xs font-semibold">Tanggal</label>
                    <input id="tanggal" name="tanggal" type="date" value="{{ old('tanggal') }}" required class="min-h-[44px] w-full rounded-[10px] border-2 border-[#e5e5e5] px-3 text-sm">
                </div>
                <div>
                    <label for="nama_libur" class="mb-1 block text-xs font-semibold">Nama hari libur</label>
                    <input id="nama_libur" name="nama_libur" type="text" value="{{ old('nama_libur') }}" required maxlength="120" class="min-h-[44px] w-full rounded-[10px] border-2 border-[#e5e5e5] px-3 text-sm" placeholder="Hari Raya Natal">
                </div>
                <label class="flex min-h-[44px] cursor-pointer items-center gap-2.5 text-sm text-[#525252]">
                    <input type="checkbox" name="is_cuti_bersama" value="1" class="h-4 w-4 rounded border-2 border-[#e5e5e5]">
                    <span>Termasuk cuti bersama</span>
                </label>
                <x-button type="submit" variant="primary" class="w-full">Simpan hari libur</x-button>
            </form>
        </x-card>

        <x-card padding="p-4 sm:p-5" class="lg:col-span-2">
            <h2 class="mb-4 text-base font-bold text-[#3c3c3c]">Daftar hari libur terdaftar</h2>

            <div class="overflow-x-auto">
                <table class="w-full min-w-[520px] text-left text-sm">
                    <thead>
                        <tr class="border-b-2 border-[#e5e5e5] text-xs font-semibold text-[#525252]">
                            <th class="pb-3 pr-3">Tanggal</th>
                            <th class="pb-3 pr-3">Keterangan</th>
                            <th class="pb-3 pr-3">Kategori</th>
                            <th class="pb-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#e5e5e5]">
                        @forelse ($liburs as $l)
                            <tr>
                                <td class="py-3 pr-3 font-mono text-xs font-semibold tabular-nums">{{ $l->tanggal->format('Y-m-d') }}</td>
                                <td class="py-3 pr-3 font-semibold text-[#3c3c3c]">{{ $l->nama_libur }}</td>
                                <td class="py-3 pr-3">
                                    <x-badge :variant="$l->is_cuti_bersama ? 'yellow' : 'blue'">
                                        {{ $l->is_cuti_bersama ? 'Cuti bersama' : 'Libur nasional' }}
                                    </x-badge>
                                </td>
                                <td class="py-3 text-right">
                                    <form method="POST" action="{{ route('master.hari-libur.destroy', $l) }}"
                                          @submit.prevent="$dispatch('open-confirm', {
                                              form: $el,
                                              title: 'Hapus hari libur',
                                              message: {{ Js::from("Tanggal {$l->tanggal->format('d M Y')} ({$l->nama_libur}) akan dihapus.") }},
                                              confirmText: 'Ya, hapus'
                                          })">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="inline-flex min-h-[36px] items-center rounded-[8px] border border-[#e5e5e5] px-2.5 text-xs font-semibold text-[#b91c1c] hover:border-[#ff4b4b]">Hapus</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="py-6 text-center text-sm text-[#777777]">Belum ada hari libur nasional yang didaftarkan.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="mt-4">{{ $liburs->links() }}</div>
        </x-card>
    </div>
</x-layouts.app>
