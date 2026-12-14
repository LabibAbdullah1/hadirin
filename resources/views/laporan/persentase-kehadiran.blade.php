<x-layouts.app title="Laporan 3: Persentase Kehadiran Bulanan">
    <div class="space-y-6">
        <x-card padding="p-4">
            <form method="GET" class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="text-sm font-bold text-[#3c3c3c]">Persentase Kehadiran Karyawan</h2>
                    <p class="text-xs text-[#777777]">Ringkasan tingkat kehadiran, keterlambatan, cuti, dan ketidakhadiran karyawan setiap bulan.</p>
                </div>
                <div class="flex flex-wrap gap-2">
                    <input name="q" type="search" value="{{ $search }}" placeholder="Cari nama atau NIK" class="min-h-[44px] rounded-[10px] border-2 border-[#e5e5e5] bg-white px-3 text-sm">
                    @php
                        $bulanOpts = $bulans->mapWithKeys(fn ($b) => [$b => $b])->all();
                    @endphp
                    <x-select name="bulan" width="w-40 font-mono" :selected="$selectedBulan" :options="$bulanOpts" />
                    <x-button type="submit" variant="secondary">Filter</x-button>
                    <a href="{{ route('laporan.persentase-kehadiran.export', ['bulan' => $selectedBulan, 'q' => $search]) }}"
                       class="inline-flex min-h-[44px] items-center gap-2 rounded-[12px] border-b-[3px] border-[#46a302] bg-[#58cc02] px-4 text-xs font-semibold text-[#1f3b00] hover:bg-[#52be02]">
                        <x-icon name="file" class="h-4 w-4" />
                        <span>Ekspor Excel</span>
                    </a>
                </div>
            </form>
        </x-card>

        <x-card>
            <div class="overflow-x-auto">
                <table class="w-full min-w-[760px] text-left text-sm">
                    <thead>
                        <tr class="border-b-2 border-[#e5e5e5] text-xs font-semibold text-[#525252]">
                            <th class="pb-3 pr-3">NIK</th>
                            <th class="pb-3 pr-3">Karyawan</th>
                            <th class="pb-3 pr-3">Unit</th>
                            <th class="pb-3 pr-3 text-right">Jadwal</th>
                            <th class="pb-3 pr-3 text-right">Masuk</th>
                            <th class="pb-3 pr-3 text-right">Telat / Alpha</th>
                            <th class="pb-3 pr-3 text-right">Lembur</th>
                            <th class="pb-3 text-right">Kehadiran</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#e5e5e5]">
                        @foreach ($paginator as $row)
                            <tr>
                                <td class="py-3 pr-3 font-mono text-xs font-semibold">{{ $row->nik_karyawan }}</td>
                                <td class="py-3 pr-3">
                                    <p class="font-semibold text-[#3c3c3c]">{{ $row->nama_lengkap }}</p>
                                    <p class="text-xs text-[#777777]">{{ $row->nama_jabatan }}</p>
                                </td>
                                <td class="py-3 pr-3 text-xs text-[#525252]">{{ $row->nama_unit }}</td>
                                <td class="py-3 pr-3 text-right font-mono tabular-nums">{{ $row->total_jadwal }}</td>
                                <td class="py-3 pr-3 text-right font-mono tabular-nums">{{ $row->total_masuk }}</td>
                                <td class="py-3 pr-3 text-right font-mono text-xs tabular-nums">{{ $row->total_terlambat }} / {{ $row->total_alpha }}</td>
                                <td class="py-3 pr-3 text-right font-mono text-xs tabular-nums">{{ $row->total_menit_lembur }} mnt</td>
                                <td class="py-3 text-right">
                                    <x-badge :variant="$row->persentase_hadir >= 90 ? 'green' : ($row->persentase_hadir >= 75 ? 'yellow' : 'red')">
                                        {{ number_format((float) $row->persentase_hadir, 1) }}%
                                    </x-badge>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="mt-4">{{ $paginator->links() }}</div>
        </x-card>
    </div>
</x-layouts.app>
