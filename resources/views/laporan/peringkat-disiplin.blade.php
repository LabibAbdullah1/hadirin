<x-layouts.app title="Laporan 2: Peringkat Disiplin Unit">
    <div class="space-y-6">
        <x-card padding="p-4">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="text-sm font-bold text-[#3c3c3c]">Peringkat Kedisiplinan &amp; Keterlambatan</h2>
                    <p class="text-xs text-[#777777]">Urutan tingkat kedisiplinan karyawan berdasarkan akumulasi menit keterlambatan per bulan.</p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <form method="GET" class="flex items-center gap-2">
                        @php
                            $bulanOpts = $bulans->mapWithKeys(fn ($b) => [$b => $b])->all();
                        @endphp
                        <x-select name="bulan" width="w-40 font-mono" :selected="$selectedBulan" :options="$bulanOpts" :autoSubmit="true" />
                    </form>
                    <a href="{{ route('laporan.peringkat-disiplin.export', ['bulan' => $selectedBulan]) }}"
                       class="inline-flex min-h-[44px] items-center gap-2 rounded-[12px] border-b-[3px] border-[#46a302] bg-[#58cc02] px-4 text-xs font-semibold text-[#1f3b00] hover:bg-[#52be02]">
                        <x-icon name="file" class="h-4 w-4" />
                        <span>Ekspor Excel</span>
                    </a>
                </div>
            </div>
        </x-card>

        <x-card>
            <div class="overflow-x-auto">
                <table class="w-full min-w-[680px] text-left text-sm">
                    <thead>
                        <tr class="border-b-2 border-[#e5e5e5] text-xs font-semibold text-[#525252]">
                            <th class="pb-3 pr-3">Peringkat</th>
                            <th class="pb-3 pr-3">Unit kerja</th>
                            <th class="pb-3 pr-3 text-right">Total jadwal</th>
                            <th class="pb-3 pr-3 text-right">Hadir</th>
                            <th class="pb-3 pr-3 text-right">Terlambat</th>
                            <th class="pb-3 pr-3 text-right">Alpha</th>
                            <th class="pb-3 text-right">Akumulasi telat</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#e5e5e5]">
                        @foreach ($rows as $row)
                            <tr>
                                <td class="py-3 pr-3">
                                    <x-badge :variant="$row->peringkat <= 3 ? 'green' : 'yellow'">#{{ $row->peringkat }}</x-badge>
                                </td>
                                <td class="py-3 pr-3 font-semibold text-[#3c3c3c]">{{ $row->nama_unit }}</td>
                                <td class="py-3 pr-3 text-right font-mono tabular-nums">{{ $row->total_jadwal }}</td>
                                <td class="py-3 pr-3 text-right font-mono text-[#245200] tabular-nums">{{ $row->total_hadir }}</td>
                                <td class="py-3 pr-3 text-right font-mono text-[#b45309] tabular-nums">{{ $row->total_terlambat }}</td>
                                <td class="py-3 pr-3 text-right font-mono text-[#b91c1c] tabular-nums">{{ $row->total_alpha }}</td>
                                <td class="py-3 text-right font-mono font-bold tabular-nums">{{ number_format((int) $row->total_menit_terlambat) }} mnt</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-card>
    </div>
</x-layouts.app>
