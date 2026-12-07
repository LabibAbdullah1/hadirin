<x-layouts.app title="Laporan 1: Rekap Gaji Hierarki Unit">
    <div class="space-y-6">
        <x-card padding="p-4">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="text-sm font-bold text-[#3c3c3c]">Query Recursive CTE pada `vw_rekap_gaji_unit`</h2>
                    <p class="text-xs text-[#777777]">Koneksi `mysql_laporan` (`hris_laporan`) dengan agregasi unit beserta sub-unit.</p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <form method="GET" class="flex items-center gap-2">
                        @php
                            $periodeOpts = $periodes->mapWithKeys(fn ($per) => [$per => $per])->all();
                        @endphp
                        <x-select name="periode" width="w-40 font-mono" :selected="$selectedPeriode" :options="$periodeOpts" :autoSubmit="true" />
                    </form>
                    <a href="{{ route('laporan.rekap-unit.export', ['periode' => $selectedPeriode]) }}"
                       class="inline-flex min-h-[44px] items-center gap-2 rounded-[12px] border-b-[3px] border-[#46a302] bg-[#58cc02] px-4 text-xs font-semibold text-[#1f3b00] hover:bg-[#52be02]">
                        <x-icon name="file" class="h-4 w-4" />
                        <span>Ekspor Excel</span>
                    </a>
                </div>
            </div>
        </x-card>

        <x-card>
            <div class="overflow-x-auto">
                <table class="w-full min-w-[700px] text-left text-sm">
                    <thead>
                        <tr class="border-b-2 border-[#e5e5e5] text-xs font-semibold text-[#525252]">
                            <th class="pb-3 pr-3">Kode unit</th>
                            <th class="pb-3 pr-3">Nama unit</th>
                            <th class="pb-3 pr-3">Tingkat</th>
                            <th class="pb-3 pr-3 text-right">Total karyawan</th>
                            <th class="pb-3 pr-3 text-right">Total bruto</th>
                            <th class="pb-3 pr-3 text-right">Total PPh 21</th>
                            <th class="pb-3 text-right">Total gaji bersih</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#e5e5e5]">
                        @forelse ($rows as $row)
                            <tr>
                                <td class="py-3 pr-3 font-mono text-xs font-semibold">{{ $row->kode_unit }}</td>
                                <td class="py-3 pr-3 font-semibold text-[#3c3c3c]">{{ $row->nama_unit }}</td>
                                <td class="py-3 pr-3">
                                    <x-badge :variant="$row->tingkat === 'DIREKTORAT' ? 'green' : ($row->tingkat === 'DIVISI' ? 'blue' : ($row->tingkat === 'DEPARTEMEN' ? 'yellow' : 'neutral'))">
                                        {{ $row->tingkat }}
                                    </x-badge>
                                </td>
                                <td class="py-3 pr-3 text-right font-mono tabular-nums">{{ $row->total_karyawan }}</td>
                                <td class="py-3 pr-3 text-right font-mono text-xs tabular-nums">Rp {{ number_format((float) $row->total_bruto_hierarki, 0, ',', '.') }}</td>
                                <td class="py-3 pr-3 text-right font-mono text-xs tabular-nums">Rp {{ number_format((float) $row->total_pph21_hierarki, 0, ',', '.') }}</td>
                                <td class="py-3 text-right font-mono font-bold tabular-nums">Rp {{ number_format((float) $row->total_gaji_bersih_hierarki, 0, ',', '.') }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="py-6 text-center text-sm text-[#777777]">Belum ada data gaji final untuk periode ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-card>
    </div>
</x-layouts.app>
