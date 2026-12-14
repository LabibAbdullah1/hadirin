<x-layouts.app title="Laporan 4: Tren Gaji Bersih Antar Periode">
    <div class="space-y-6">
        <x-card padding="p-4">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="text-sm font-bold text-[#3c3c3c]">Perbandingan Tren Gaji Antar Periode</h2>
                    <p class="text-xs text-[#777777]">
                        @if ($mode === 'karyawan')
                            Tampilan HR Admin: perbandingan rincian gaji bersih per karyawan antar periode.
                        @else
                            Tampilan Ringkasan Unit: perbandingan total gaji bersih per unit kerja antar periode.
                        @endif
                    </p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    @if ($user->isHrAdmin())
                        <a href="{{ route('laporan.tren-gaji', ['mode' => 'unit']) }}" class="inline-flex min-h-[44px] items-center rounded-[10px] border-2 px-3 text-xs font-semibold {{ $mode === 'unit' ? 'border-[#1cb0f6] bg-[#1cb0f6]/12 text-[#0369a1]' : 'border-[#e5e5e5] bg-white text-[#525252]' }}">
                            Agregasi per unit
                        </a>
                        <a href="{{ route('laporan.tren-gaji', ['mode' => 'karyawan']) }}" class="inline-flex min-h-[44px] items-center rounded-[10px] border-2 px-3 text-xs font-semibold {{ $mode === 'karyawan' ? 'border-[#1cb0f6] bg-[#1cb0f6]/12 text-[#0369a1]' : 'border-[#e5e5e5] bg-white text-[#525252]' }}">
                            Per karyawan (HR)
                        </a>
                    @endif
                    <a href="{{ route('laporan.tren-gaji.export', ['mode' => $mode]) }}"
                       class="inline-flex min-h-[44px] items-center gap-2 rounded-[12px] border-b-[3px] border-[#46a302] bg-[#58cc02] px-4 text-xs font-semibold text-[#1f3b00] hover:bg-[#52be02]">
                        <x-icon name="file" class="h-4 w-4" />
                        <span>Ekspor Excel</span>
                    </a>
                </div>
            </div>
        </x-card>

        <x-card>
            <div class="overflow-x-auto">
                <table class="w-full min-w-[720px] text-left text-sm">
                    <thead>
                        <tr class="border-b-2 border-[#e5e5e5] text-xs font-semibold text-[#525252]">
                            <th class="pb-3 pr-3">Periode</th>
                            @if ($mode === 'karyawan')
                                <th class="pb-3 pr-3">Karyawan</th>
                                <th class="pb-3 pr-3">Unit</th>
                            @else
                                <th class="pb-3 pr-3">Unit</th>
                                <th class="pb-3 pr-3">Tingkat</th>
                            @endif
                            <th class="pb-3 pr-3 text-right">Periode sebelumnya</th>
                            <th class="pb-3 pr-3 text-right">Periode berjalan</th>
                            <th class="pb-3 text-right">Selisih (`LAG`)</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#e5e5e5]">
                        @foreach ($rows as $row)
                            @php
                                $current = $mode === 'karyawan' ? (float) $row->gaji_bersih : (float) $row->total_gaji_bersih;
                                $prev = $row->gaji_periode_sebelumnya !== null ? (float) $row->gaji_periode_sebelumnya : null;
                                $diff = $row->selisih_gaji !== null ? (float) $row->selisih_gaji : null;
                            @endphp
                            <tr>
                                <td class="py-3 pr-3 font-mono text-xs font-semibold">{{ $row->kode_periode }}</td>
                                @if ($mode === 'karyawan')
                                    <td class="py-3 pr-3 font-semibold text-[#3c3c3c]">{{ $row->nama_lengkap }} <span class="font-mono text-xs text-[#777777]">({{ $row->nik_karyawan }})</span></td>
                                    <td class="py-3 pr-3 text-xs text-[#525252]">{{ $row->nama_unit }}</td>
                                @else
                                    <td class="py-3 pr-3 font-semibold text-[#3c3c3c]">{{ $row->nama_unit }}</td>
                                    <td class="py-3 pr-3"><x-badge>{{ $row->tingkat }}</x-badge></td>
                                @endif
                                <td class="py-3 pr-3 text-right font-mono text-xs tabular-nums">
                                    {{ $prev !== null ? 'Rp ' . number_format($prev, 0, ',', '.') : '-' }}
                                </td>
                                <td class="py-3 pr-3 text-right font-mono font-semibold tabular-nums">
                                    Rp {{ number_format($current, 0, ',', '.') }}
                                </td>
                                <td class="py-3 text-right">
                                    @if ($diff === null)
                                        <span class="text-xs text-[#777777]">Periode awal</span>
                                    @elseif ($diff > 0)
                                        <x-badge variant="green">+Rp {{ number_format($diff, 0, ',', '.') }}</x-badge>
                                    @elseif ($diff < 0)
                                        <x-badge variant="red">-Rp {{ number_format(abs($diff), 0, ',', '.') }}</x-badge>
                                    @else
                                        <x-badge>Rp 0</x-badge>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-card>
    </div>
</x-layouts.app>
