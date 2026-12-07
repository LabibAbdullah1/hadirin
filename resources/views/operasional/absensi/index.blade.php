<x-layouts.app title="Terminal Absensi Shift">
    <div class="space-y-6">
        @if ($user->isHrAdmin())
            <x-card padding="p-4">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <form method="GET" class="flex flex-wrap items-center gap-3">
                        <label class="text-xs font-semibold text-[#3c3c3c]">Pilih karyawan uji</label>
                        @php
                            $karyawanOpts = $karyawans->mapWithKeys(fn ($k) => [$k->karyawan_id => "{$k->nik_karyawan} - {$k->nama_lengkap}"])->all();
                        @endphp
                        <x-select name="karyawan_id" width="w-full sm:w-72" :selected="$karyawanId" :options="$karyawanOpts" :autoSubmit="true" />
                        <x-button type="submit" variant="secondary">Muat jadwal</x-button>
                    </form>

                    <div class="flex flex-wrap items-center gap-2">
                        <a href="{{ route('kiosk.index') }}" class="inline-flex min-h-[44px] items-center gap-2 rounded-[12px] border-b-[3px] border-[#46a302] bg-[#58cc02] px-4 text-xs font-semibold text-[#1f3b00] hover:bg-[#52be02]">
                            Buka Kiosk QR (Pos Pabrik)
                        </a>
                        @if ($karyawanId > 0)
                            <a href="{{ route('master.karyawan.kartu-qr', $karyawanId) }}" class="inline-flex min-h-[44px] items-center rounded-[12px] border-2 border-[#e5e5e5] bg-white px-3.5 text-xs font-semibold text-[#0369a1] hover:border-[#1cb0f6]">
                                Lihat Kartu QR
                            </a>
                        @endif
                    </div>
                </div>
            </x-card>

            <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
                <x-card>
                    <div class="mb-4 flex items-center justify-between">
                        <h2 class="text-base font-bold text-[#3c3c3c]">Koreksi / Simulasi Scan Masuk</h2>
                        <x-badge variant="green">sp_catat_absensi_masuk</x-badge>
                    </div>
                    <form method="POST" action="{{ route('absensi.masuk') }}" class="space-y-4">
                        @csrf
                        <input type="hidden" name="karyawan_id" value="{{ $karyawanId }}">
                        <div>
                            <label for="waktu_scan" class="mb-1.5 block text-xs font-semibold text-[#3c3c3c]">Waktu scan masuk</label>
                            <input id="waktu_scan" name="waktu_scan" type="datetime-local" step="1"
                                   value="{{ old('waktu_scan', now()->format('Y-m-d\TH:i:s')) }}" required
                                   class="min-h-[44px] w-full rounded-[10px] border-2 border-[#e5e5e5] px-3 text-sm font-mono tabular-nums">
                        </div>
                        <div>
                            <label class="mb-1.5 block text-xs font-semibold text-[#3c3c3c]">Metode mesin</label>
                            <x-select name="metode_scan"
                                      :selected="old('metode_scan', 'KOREKSI_HR')"
                                      :options="[
                                          'KOREKSI_HR' => 'KOREKSI_HR',
                                          'QR_CODE' => 'QR_CODE',
                                          'MESIN_FINGERPRINT' => 'MESIN_FINGERPRINT',
                                          'FACE_RECOGNITION' => 'FACE_RECOGNITION',
                                      ]" />
                        </div>
                        <x-button type="submit" variant="primary" class="w-full">Catat scan masuk</x-button>
                    </form>
                </x-card>

                <x-card>
                    <div class="mb-4 flex items-center justify-between">
                        <h2 class="text-base font-bold text-[#3c3c3c]">Koreksi / Simulasi Scan Pulang</h2>
                        <x-badge variant="blue">sp_catat_absensi_pulang</x-badge>
                    </div>
                    <form method="POST" action="{{ route('absensi.pulang') }}" class="space-y-4">
                        @csrf
                        <input type="hidden" name="karyawan_id" value="{{ $karyawanId }}">
                        <div>
                            <label for="waktu_scan_pulang" class="mb-1.5 block text-xs font-semibold text-[#3c3c3c]">Waktu scan pulang</label>
                            <input id="waktu_scan_pulang" name="waktu_scan_pulang" type="datetime-local" step="1"
                                   value="{{ old('waktu_scan_pulang', now()->format('Y-m-d\TH:i:s')) }}" required
                                   class="min-h-[44px] w-full rounded-[10px] border-2 border-[#e5e5e5] px-3 text-sm font-mono tabular-nums">
                        </div>
                        <p class="rounded-[10px] border border-[#e5e5e5] bg-[#f7f7f7] p-3 text-xs text-[#525252]">
                            Lembur dihitung otomatis di database dengan tarif bertingkat PP 35/2021 (1.5x jam pertama, 2x jam berikutnya).
                        </p>
                        <x-button type="submit" variant="blue" class="w-full">Catat scan pulang</x-button>
                    </form>
                </x-card>
            </div>
        @else
            <x-card padding="p-5">
                <div class="flex flex-col items-center gap-5 sm:flex-row sm:justify-between">
                    <div class="space-y-1.5 text-center sm:text-left">
                        <x-badge variant="green">Absensi QR Kartu ID</x-badge>
                        <h2 class="text-base font-bold text-[#3c3c3c]">Kartu QR Absensi Anda</h2>
                        <p class="text-xs text-[#525252]">Tunjukkan QR Code ini ke Tablet Kiosk di pos masuk pabrik saat tiba dan pulang kerja. Waktu dicatat otomatis oleh server.</p>
                        <div class="pt-2">
                            <a href="{{ route('absensi.kartu-saya') }}" class="inline-flex min-h-[44px] items-center rounded-[10px] border-2 border-[#e5e5e5] bg-white px-4 text-xs font-semibold text-[#0369a1] hover:border-[#1cb0f6]">
                                Buka & Cetak Kartu ID
                            </a>
                        </div>
                    </div>
                    @if ($qrSvg)
                        <div class="h-36 w-36 shrink-0 rounded-[12px] border-2 border-[#e5e5e5] bg-white p-2">
                            <img src="{{ $qrSvg }}" alt="QR Absensi" class="h-full w-full object-contain">
                        </div>
                    @endif
                </div>
            </x-card>
        @endif

        <x-card padding="p-4 sm:p-5">
            <h3 class="mb-4 text-base font-bold text-[#3c3c3c]">Riwayat jadwal & absensi</h3>

            <!-- Reflow Kartu Mobile -->
            <div class="space-y-3 md:hidden">
                @foreach ($jadwals as $j)
                    <div class="rounded-[12px] border-2 border-[#e5e5e5] bg-[#f7f7f7] p-4 space-y-2.5">
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <p class="font-mono text-xs font-semibold text-[#525252] tabular-nums">{{ $j->tanggal_kerja->format('Y-m-d') }}</p>
                                <p class="text-sm font-bold text-[#3c3c3c]">{{ $j->shift->kode_shift }}</p>
                                <p class="font-mono text-xs text-[#777777] tabular-nums">{{ $j->waktu_mulai_rencana->format('d/m H:i') }} – {{ $j->waktu_selesai_rencana->format('d/m H:i') }}</p>
                            </div>
                            <x-badge :variant="$j->status_kehadiran === 'HADIR' ? 'green' : ($j->status_kehadiran === 'TERLAMBAT' ? 'yellow' : ($j->status_kehadiran === 'ALPHA' ? 'red' : 'blue'))">
                                {{ $j->status_kehadiran }}
                            </x-badge>
                        </div>
                        <div class="grid grid-cols-2 gap-2 rounded-[8px] border border-[#e5e5e5] bg-white p-2.5 text-xs">
                            <div>
                                <p class="text-[#777777]">Masuk</p>
                                <p class="font-mono font-semibold tabular-nums">{{ $j->absensi?->waktu_scan_masuk?->format('H:i:s') ?? '-' }}</p>
                            </div>
                            <div>
                                <p class="text-[#777777]">Pulang</p>
                                <p class="font-mono font-semibold tabular-nums">{{ $j->absensi?->waktu_scan_pulang?->format('H:i:s') ?? '-' }}</p>
                            </div>
                            <div>
                                <p class="text-[#777777]">Terlambat</p>
                                <p class="font-mono font-semibold tabular-nums">{{ $j->absensi?->menit_terlambat ?? 0 }} mnt</p>
                            </div>
                            <div>
                                <p class="text-[#777777]">Lembur</p>
                                <p class="font-mono font-semibold tabular-nums">{{ $j->absensi?->menit_lembur ?? 0 }} mnt</p>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            <!-- Tabel Desktop -->
            <div class="hidden overflow-x-auto md:block">
                <table class="w-full min-w-[740px] text-left text-sm">
                    <thead>
                        <tr class="border-b-2 border-[#e5e5e5] text-xs font-semibold text-[#525252]">
                            <th class="pb-3 pr-3">Tanggal</th>
                            <th class="pb-3 pr-3">Shift rencana</th>
                            <th class="pb-3 pr-3">Scan masuk</th>
                            <th class="pb-3 pr-3">Scan pulang</th>
                            <th class="pb-3 pr-3 text-right">Terlambat</th>
                            <th class="pb-3 pr-3 text-right">Lembur</th>
                            <th class="pb-3 text-right">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#e5e5e5]">
                        @foreach ($jadwals as $j)
                            <tr>
                                <td class="py-3 pr-3 font-mono text-xs tabular-nums">{{ $j->tanggal_kerja->format('Y-m-d') }}</td>
                                <td class="py-3 pr-3">
                                    <p class="font-semibold text-[#3c3c3c]">{{ $j->shift->kode_shift }}</p>
                                    <p class="font-mono text-xs text-[#777777] tabular-nums">{{ $j->waktu_mulai_rencana->format('d/m H:i') }} – {{ $j->waktu_selesai_rencana->format('d/m H:i') }}</p>
                                </td>
                                <td class="py-3 pr-3 font-mono text-xs tabular-nums">{{ $j->absensi?->waktu_scan_masuk?->format('d/m H:i:s') ?? '-' }}</td>
                                <td class="py-3 pr-3 font-mono text-xs tabular-nums">{{ $j->absensi?->waktu_scan_pulang?->format('d/m H:i:s') ?? '-' }}</td>
                                <td class="py-3 pr-3 text-right font-mono text-xs tabular-nums">{{ $j->absensi?->menit_terlambat ?? 0 }} mnt</td>
                                <td class="py-3 pr-3 text-right font-mono text-xs tabular-nums">{{ $j->absensi?->menit_lembur ?? 0 }} mnt</td>
                                <td class="py-3 text-right">
                                    <x-badge :variant="$j->status_kehadiran === 'HADIR' ? 'green' : ($j->status_kehadiran === 'TERLAMBAT' ? 'yellow' : ($j->status_kehadiran === 'ALPHA' ? 'red' : 'blue'))">
                                        {{ $j->status_kehadiran }}
                                    </x-badge>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="mt-4">{{ $jadwals->links() }}</div>
        </x-card>
    </div>
</x-layouts.app>
