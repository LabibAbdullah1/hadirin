<x-layouts.app title="Riwayat & Audit Log Sistem">
    <div class="space-y-6">
        <x-card padding="p-4">
            <form method="GET" class="flex flex-wrap items-center gap-2">
                @php
                    $tahunOpts = ['' => 'Semua tahun partisi'] + $tahuns->mapWithKeys(fn ($th) => [$th => (string) $th])->all();
                    $tabelOpts = ['' => 'Semua tabel'] + $tabels->mapWithKeys(fn ($tb) => [$tb => $tb])->all();
                    $aksiOpts = ['' => 'Semua aksi'] + collect($aksis)->mapWithKeys(fn ($ak) => [$ak => $ak])->all();
                @endphp
                <x-select name="tahun" width="w-full sm:w-48 font-mono" :selected="$tahun ?? ''" :options="$tahunOpts" />
                <x-select name="tabel" width="w-full sm:w-48 font-mono" :selected="$tabel ?? ''" :options="$tabelOpts" />
                <x-select name="aksi" width="w-full sm:w-44 font-mono" :selected="$aksi ?? ''" :options="$aksiOpts" />
                <x-button type="submit" variant="secondary">Terapkan filter</x-button>
            </form>
        </x-card>

        <x-card>
            <div class="overflow-x-auto">
                <table class="w-full min-w-[760px] text-left text-sm">
                    <thead>
                        <tr class="border-b-2 border-[#e5e5e5] text-xs font-semibold text-[#525252]">
                            <th class="pb-3 pr-3">Waktu log</th>
                            <th class="pb-3 pr-3">Tabel</th>
                            <th class="pb-3 pr-3">Aksi</th>
                            <th class="pb-3 pr-3">Record ID</th>
                            <th class="pb-3 pr-3">User DB</th>
                            <th class="pb-3">Keterangan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#e5e5e5]">
                        @forelse ($logs as $log)
                            <tr>
                                <td class="py-3 pr-3 font-mono text-xs tabular-nums">{{ $log->waktu_log->format('Y-m-d H:i:s') }}</td>
                                <td class="py-3 pr-3 font-mono text-xs font-semibold">{{ $log->nama_tabel }}</td>
                                <td class="py-3 pr-3">
                                    <x-badge :variant="$log->aksi === 'PROSES_GAJI' ? 'green' : ($log->aksi === 'EVENT_ALPHA' ? 'yellow' : ($log->aksi === 'REJECT' ? 'red' : 'blue'))">
                                        {{ $log->aksi }}
                                    </x-badge>
                                </td>
                                <td class="py-3 pr-3 font-mono text-xs">{{ $log->record_id }}</td>
                                <td class="py-3 pr-3 font-mono text-xs text-[#525252]">{{ $log->user_db }}</td>
                                <td class="py-3 text-xs text-[#3c3c3c]">{{ $log->keterangan }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-6 text-center text-sm text-[#777777]">Belum ada catatan audit log untuk filter ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="mt-4">{{ $logs->links() }}</div>
        </x-card>
    </div>
</x-layouts.app>
