<x-layouts.app title="Dashboard">
    <div class="space-y-6" x-data="{ passwordModal: {{ $errors->hasAny(['current_password', 'password']) ? 'true' : 'false' }} }">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-xl font-bold text-[#3c3c3c]">Ringkasan operasional</h2>
                <p class="text-sm text-[#525252]">
                    {{ $user->karyawan?->nama_lengkap ?? $user->username }}
                    @if ($user->karyawan?->unit)
                        · {{ $user->karyawan->unit->nama_unit }}
                    @endif
                </p>
            </div>
            <div class="flex flex-wrap gap-2">
                @if ($user->isHrAdmin())
                    <a href="{{ route('master.karyawan.index') }}" class="inline-flex min-h-[44px] items-center gap-2 rounded-[12px] border-b-[3px] border-[#46a302] bg-[#58cc02] px-4 py-2 text-sm font-semibold text-[#1f3b00] hover:bg-[#52be02]">
                        <x-icon name="users" class="h-[18px] w-[18px]" />
                        <span>Data karyawan</span>
                    </a>
                    <a href="{{ route('master.shift.index') }}" class="inline-flex min-h-[44px] items-center gap-2 rounded-[12px] border-b-[3px] border-[#d9a300] bg-[#ffc800] px-4 py-2 text-sm font-semibold text-[#3c3c3c] hover:bg-[#f2be00]">
                        <x-icon name="calendar" class="h-[18px] w-[18px]" />
                        <span>Jadwal shift</span>
                    </a>
                    <a href="{{ route('payroll.index') }}" class="inline-flex min-h-[44px] items-center gap-2 rounded-[12px] border-b-[3px] border-[#0284c7] bg-[#1cb0f6] px-4 py-2 text-sm font-semibold text-[#073047] hover:bg-[#17a3e6]">
                        <x-icon name="wallet" class="h-[18px] w-[18px]" />
                        <span>Payroll</span>
                    </a>
                @elseif ($user->isKaryawan())
                    <a href="{{ route('absensi.index') }}" class="inline-flex min-h-[44px] items-center gap-2 rounded-[12px] border-b-[3px] border-[#46a302] bg-[#58cc02] px-4 py-2 text-sm font-semibold text-[#1f3b00] hover:bg-[#52be02]">
                        <x-icon name="clock" class="h-[18px] w-[18px]" />
                        <span>Terminal absensi</span>
                    </a>
                    <a href="{{ route('cuti.index') }}" class="inline-flex min-h-[44px] items-center gap-2 rounded-[12px] border-b-[3px] border-[#d9a300] bg-[#ffc800] px-4 py-2 text-sm font-semibold text-[#3c3c3c] hover:bg-[#f2be00]">
                        <x-icon name="calendar" class="h-[18px] w-[18px]" />
                        <span>Pengajuan cuti</span>
                    </a>
                @endif
                <x-button type="button" variant="secondary" @click="passwordModal = true">
                    <x-icon name="lock" class="h-[18px] w-[18px]" />
                    <span>Ganti kata sandi</span>
                </x-button>
            </div>
        </div>

        @if ($user->isHrAdmin())
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <a href="{{ route('master.karyawan.index') }}" class="block transition-transform hover:-translate-y-0.5">
                    <x-stat-card label="Karyawan aktif" :value="$stats['karyawan_aktif']" :meta="'Terdaftar di ' . $stats['unit_aktif'] . ' unit aktif'" accent="green" />
                </a>
                <a href="{{ route('master.shift.index') }}" class="block transition-transform hover:-translate-y-0.5">
                    <x-stat-card label="Jadwal shift hari ini" :value="$stats['jadwal_hari_ini']" :meta="$stats['hadir_hari_ini'] . ' hadir · ' . $stats['terlambat_hari_ini'] . ' telat · ' . $stats['belum_scan_hari_ini'] . ' belum scan'" accent="blue" />
                </a>
                <a href="{{ route('cuti.index', ['status' => 'MENUNGGU']) }}" class="block transition-transform hover:-translate-y-0.5">
                    <x-stat-card label="Cuti menunggu persetujuan" :value="$stats['cuti_menunggu']" meta="Memerlukan keputusan HR" accent="yellow" />
                </a>
                <a href="{{ route('payroll.index') }}" class="block transition-transform hover:-translate-y-0.5">
                    <x-stat-card label="Periode gaji terbaru" :value="$latestPeriode ? $latestPeriode->kode_periode : '-'" :meta="$latestPeriode ? 'Status: ' . $latestPeriode->status_periode : 'Belum ada periode'" :accent="$latestPeriode?->status_periode === 'FINAL' ? 'green' : 'red'" />
                </a>
            </div>

            <!-- Ringkasan Kehadiran 6 Status & Matriks Per Shift (BIZ-02) -->
            <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
                <x-card class="lg:col-span-2">
                    <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <h3 class="text-sm font-bold text-[#3c3c3c]">Kehadiran hari ini per status &amp; shift</h3>
                            <p class="text-xs text-[#777777]">Pantauan langsung status hadir, terlambat, sakit, cuti, alpha, dan belum scan.</p>
                        </div>
                        <div class="flex flex-wrap gap-1.5">
                            <x-badge variant="green">Hadir: {{ $stats['hadir_hari_ini'] }}</x-badge>
                            <x-badge variant="yellow">Telat: {{ $stats['terlambat_hari_ini'] }}</x-badge>
                            <x-badge variant="blue">Sakit: {{ $stats['sakit_hari_ini'] }}</x-badge>
                            <x-badge variant="blue">Cuti: {{ $stats['cuti_hari_ini'] }}</x-badge>
                            <x-badge variant="red">Alpha: {{ $stats['alpha_hari_ini'] }}</x-badge>
                            <x-badge>Belum scan: {{ $stats['belum_scan_hari_ini'] }}</x-badge>
                        </div>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs">
                            <thead>
                                <tr class="border-b-2 border-[#e5e5e5] text-[#525252]">
                                    <th class="pb-2 pr-3">Shift</th>
                                    <th class="pb-2 pr-3 text-right">Jadwal</th>
                                    <th class="pb-2 pr-3 text-right">Hadir</th>
                                    <th class="pb-2 pr-3 text-right">Telat</th>
                                    <th class="pb-2 pr-3 text-right">Belum Scan</th>
                                    <th class="pb-2 text-right">Alpha</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-[#e5e5e5]">
                                @foreach ($shiftMatrix as $sm)
                                    <tr>
                                        <td class="py-2 pr-3 font-semibold text-[#3c3c3c]">{{ $sm->kode_shift }}</td>
                                        <td class="py-2 pr-3 text-right font-mono tabular-nums">{{ (int) $sm->total_jadwal }}</td>
                                        <td class="py-2 pr-3 text-right font-mono font-semibold text-[#15803d] tabular-nums">{{ (int) $sm->hadir }}</td>
                                        <td class="py-2 pr-3 text-right font-mono font-semibold text-[#a16207] tabular-nums">{{ (int) $sm->terlambat }}</td>
                                        <td class="py-2 pr-3 text-right font-mono text-[#0369a1] tabular-nums">{{ (int) $sm->belum_scan }}</td>
                                        <td class="py-2 text-right font-mono font-semibold text-[#b91c1c] tabular-nums">{{ (int) $sm->alpha }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </x-card>

                <!-- Akumulasi Gaji Realtime Bulan Berjalan (HR) -->
                <x-card class="lg:col-span-1">
                    <div class="mb-2 flex items-center justify-between">
                        <h3 class="text-sm font-bold text-[#3c3c3c]">Akumulasi gaji realtime</h3>
                        <x-badge variant="green">{{ $realtimePayroll['bulan'] }}</x-badge>
                    </div>
                    <p class="text-xs text-[#777777]">Estimasi akumulasi beban gaji {{ $realtimePayroll['jumlah_karyawan'] }} karyawan aktif bulan ini sebelum finalisasi.</p>
                    <p class="mt-3 font-mono text-2xl font-bold text-[#1f3b00] tabular-nums">
                        Rp {{ number_format($realtimePayroll['total_gaji_bersih'], 0, ',', '.') }}
                    </p>
                    <p class="text-[11px] text-[#525252]">Estimasi total gaji bersih berjalan</p>

                    <div class="mt-3 space-y-1.5 border-t border-[#e5e5e5] pt-3 text-xs">
                        <div class="flex justify-between">
                            <span class="text-[#777777]">Total Bruto Berjalan</span>
                            <span class="font-mono font-semibold tabular-nums">Rp {{ number_format($realtimePayroll['total_bruto'], 0, ',', '.') }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-[#777777]">Akumulasi Lembur</span>
                            <span class="font-mono font-semibold text-[#15803d] tabular-nums">+Rp {{ number_format($realtimePayroll['total_lembur'], 0, ',', '.') }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-[#777777]">Potongan Absensi</span>
                            <span class="font-mono font-semibold text-[#b91c1c] tabular-nums">-Rp {{ number_format($realtimePayroll['total_potongan_absensi'], 0, ',', '.') }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-[#777777]">BPJS &amp; PPh 21 TER</span>
                            <span class="font-mono font-semibold text-[#525252] tabular-nums">-Rp {{ number_format($realtimePayroll['total_potongan_bpjs'] + $realtimePayroll['total_pph21'], 0, ',', '.') }}</span>
                        </div>
                    </div>
                </x-card>
            </div>

            <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
                <x-card>
                    <div class="mb-4 flex items-center justify-between">
                        <div>
                            <h3 class="text-sm font-bold text-[#3c3c3c]">Keputusan cuti tertunda</h3>
                            <p class="text-xs text-[#777777]">Setujui atau tolak langsung dari ringkasan HR.</p>
                        </div>
                        <a href="{{ route('cuti.index', ['status' => 'MENUNGGU']) }}" class="text-xs font-semibold text-[#0284c7] hover:underline">Lihat semua</a>
                    </div>
                    <div class="space-y-3">
                        @forelse ($pendingCuti as $cuti)
                            <div class="flex flex-col gap-3 rounded-[10px] border-2 border-[#e5e5e5] bg-[#f7f7f7] p-3.5 sm:flex-row sm:items-center sm:justify-between">
                                <div class="min-w-0">
                                    <p class="truncate text-sm font-semibold text-[#3c3c3c]">{{ $cuti->karyawan->nama_lengkap }}</p>
                                    <p class="text-xs text-[#525252] tabular-nums">{{ $cuti->jenisCuti->nama_cuti }} · {{ $cuti->tanggal_mulai->format('d M') }}–{{ $cuti->tanggal_selesai->format('d M Y') }} ({{ $cuti->jumlah_hari }} hr)</p>
                                </div>
                                <div class="flex shrink-0 gap-2">
                                    <form method="POST" action="{{ route('cuti.approve', $cuti) }}">
                                        @csrf
                                        <input type="hidden" name="keputusan" value="DISETUJUI">
                                        <button type="submit" class="min-h-[40px] rounded-[10px] border-b-2 border-[#46a302] bg-[#58cc02] px-3 text-xs font-semibold text-[#1f3b00] hover:bg-[#52be02]">Setujui</button>
                                    </form>
                                    <form method="POST" action="{{ route('cuti.approve', $cuti) }}">
                                        @csrf
                                        <input type="hidden" name="keputusan" value="DITOLAK">
                                        <button type="submit" class="min-h-[40px] rounded-[10px] border-b-2 border-[#dc2626] bg-[#ff4b4b] px-3 text-xs font-semibold text-white hover:bg-[#ef4444]">Tolak</button>
                                    </form>
                                </div>
                            </div>
                        @empty
                            <p class="text-sm text-[#777777]">Tidak ada pengajuan cuti yang menunggu persetujuan.</p>
                        @endforelse
                    </div>
                </x-card>

                <x-card>
                    <div class="mb-4 flex items-center justify-between">
                        <div>
                            <h3 class="text-sm font-bold text-[#3c3c3c]">Jadwal shift terdekat</h3>
                            <p class="text-xs text-[#777777]">Diurutkan dari jadwal hari ini dan tanggal terdekat.</p>
                        </div>
                        <a href="{{ route('absensi.index') }}" class="text-xs font-semibold text-[#0284c7] hover:underline">Terminal absensi</a>
                    </div>
                    <div class="space-y-2.5">
                        @forelse ($jadwalTerdekat as $j)
                            <div class="flex items-center justify-between gap-3 rounded-[10px] border border-[#e5e5e5] px-3.5 py-2.5">
                                <div class="min-w-0">
                                    <p class="truncate text-sm font-semibold text-[#3c3c3c]">{{ $j->karyawan->nama_lengkap }}</p>
                                    <p class="font-mono text-xs text-[#525252] tabular-nums">{{ $j->tanggal_kerja->format('d M Y') }} · {{ $j->shift->kode_shift }} ({{ $j->waktu_mulai_rencana->format('H:i') }}–{{ $j->waktu_selesai_rencana->format('H:i') }})</p>
                                </div>
                                <x-badge :variant="$j->status_kehadiran === 'HADIR' ? 'green' : ($j->status_kehadiran === 'TERLAMBAT' ? 'yellow' : ($j->status_kehadiran === 'ALPHA' ? 'red' : 'blue'))">
                                    {{ $j->status_kehadiran }}
                                </x-badge>
                            </div>
                        @empty
                            <p class="text-sm text-[#777777]">Belum ada jadwal shift terjadwal.</p>
                        @endforelse
                    </div>
                </x-card>
            </div>

            <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
                <x-card>
                    <div class="mb-4 flex items-center justify-between">
                        <h3 class="text-sm font-bold text-[#3c3c3c]">Status penggajian periode terbaru</h3>
                        <a href="{{ route('payroll.index') }}" class="text-xs font-semibold text-[#0284c7] hover:underline">Kelola payroll</a>
                    </div>
                    @if ($latestPeriode)
                        <div class="rounded-[12px] border-2 border-[#e5e5e5] bg-[#f7f7f7] p-4">
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-mono text-base font-bold text-[#3c3c3c]">Periode {{ $latestPeriode->kode_periode }}</span>
                                <x-badge :variant="$latestPeriode->status_periode === 'FINAL' ? 'green' : 'yellow'">{{ $latestPeriode->status_periode }}</x-badge>
                            </div>
                            <div class="mt-3 grid grid-cols-2 gap-3 text-xs">
                                <div class="rounded-[8px] border border-[#e5e5e5] bg-white p-2.5">
                                    <p class="text-[#777777]">Karyawan digaji</p>
                                    <p class="mt-0.5 font-mono text-sm font-bold text-[#3c3c3c] tabular-nums">{{ $latestPeriode->total_karyawan }}</p>
                                </div>
                                <div class="rounded-[8px] border border-[#e5e5e5] bg-white p-2.5">
                                    <p class="text-[#777777]">Total gaji bersih</p>
                                    <p class="mt-0.5 font-mono text-sm font-bold text-[#3c3c3c] tabular-nums">Rp {{ number_format((float) $latestPeriode->total_gaji_bersih, 0, ',', '.') }}</p>
                                </div>
                            </div>
                        </div>
                    @else
                        <p class="text-sm text-[#777777]">Belum ada periode penggajian yang dibuat.</p>
                    @endif
                </x-card>

                <x-card>
                    <div class="mb-4 flex items-center justify-between">
                        <h3 class="text-sm font-bold text-[#3c3c3c]">Aktivitas audit terbaru</h3>
                        <a href="{{ route('audit.index') }}" class="text-xs font-semibold text-[#0284c7] hover:underline">Buka audit log</a>
                    </div>
                    <div class="space-y-2.5">
                        @forelse ($recentLogs as $log)
                            <div class="flex items-start justify-between gap-3 rounded-[10px] border border-[#e5e5e5] px-3.5 py-2.5">
                                <div class="min-w-0">
                                    <p class="truncate text-xs font-semibold text-[#3c3c3c]">{{ $log->nama_tabel }} · {{ $log->aksi }}</p>
                                    <p class="truncate text-xs text-[#525252]">{{ $log->keterangan }}</p>
                                </div>
                                <span class="shrink-0 font-mono text-[11px] text-[#777777] tabular-nums">{{ $log->waktu_log->format('d/m H:i') }}</span>
                            </div>
                        @empty
                            <p class="text-sm text-[#777777]">Belum ada catatan aktivitas sistem.</p>
                        @endforelse
                    </div>
                </x-card>
            </div>
        @elseif ($user->isManajerUnit())
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <x-stat-card label="Kehadiran tercatat" :value="$absensiSummary->hadir ?? 0" meta="Status hadir tepat waktu" accent="green" />
                <x-stat-card label="Keterlambatan" :value="$absensiSummary->terlambat ?? 0" meta="Jadwal dengan scan terlambat" accent="yellow" />
                <x-stat-card label="Alpha tanpa keterangan" :value="$absensiSummary->alpha ?? 0" meta="Tidak hadir tanpa keterangan" accent="red" />
                <x-stat-card label="Total gaji unit terbaru" :value="'Rp ' . number_format((float) ($unitStats->total_gaji ?? 0), 0, ',', '.')" :meta="'Periode ' . ($unitStats->kode_periode ?? '-')" accent="blue" />
            </div>

            <x-card>
                <div class="mb-4 flex items-center justify-between">
                    <h3 class="text-sm font-bold text-[#3c3c3c]">Ringkasan Total Gaji per Unit</h3>
                    <a href="{{ route('laporan.rekap-unit') }}" class="text-xs font-semibold text-[#0284c7] hover:underline">Buka laporan lengkap</a>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[560px] text-left text-sm">
                        <thead>
                            <tr class="border-b-2 border-[#e5e5e5] text-xs font-semibold text-[#525252]">
                                <th class="pb-3 pr-4">Unit</th>
                                <th class="pb-3 pr-4">Tingkat</th>
                                <th class="pb-3 pr-4 text-right">Karyawan</th>
                                <th class="pb-3 text-right">Total gaji bersih</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#e5e5e5]">
                            @foreach ($unitRekap as $row)
                                <tr>
                                    <td class="py-3 pr-4 font-semibold text-[#3c3c3c]">{{ $row->nama_unit }}</td>
                                    <td class="py-3 pr-4"><x-badge>{{ $row->tingkat }}</x-badge></td>
                                    <td class="py-3 pr-4 text-right font-mono tabular-nums">{{ $row->jumlah_karyawan_digaji }}</td>
                                    <td class="py-3 text-right font-mono font-semibold tabular-nums">Rp {{ number_format((float) $row->total_gaji_bersih, 0, ',', '.') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </x-card>
        @else
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <x-stat-card label="Sisa kuota cuti tahunan" :value="($saldoCuti->sisa_kuota ?? 0) . ' hari'" :meta="'Kuota awal ' . ($saldoCuti->kuota_awal ?? 12) . ' hari (' . ($saldoCuti->tahun ?? date('Y')) . ')'" accent="yellow" />
                <x-stat-card label="Slip gaji terbaru" :value="$slipTerbaru ? 'Rp ' . number_format((float) $slipTerbaru->gaji_bersih, 0, ',', '.') : '-'" :meta="$slipTerbaru ? 'Periode ' . $slipTerbaru->periode->kode_periode : 'Belum tersedia'" accent="green" />
                <x-stat-card label="Jadwal shift tercatat" :value="$jadwalTerbaru->count() . ' jadwal'" meta="Menampilkan 6 jadwal terakhir" accent="blue" />
            </div>

            @if ($gajiProgress)
                <!-- Tabung Loading Progres Gaji Bulan Ini (Karyawan) -->
                <x-card>
                    <div class="flex flex-col gap-4 lg:flex-row lg:items-center">
                        <!-- Visual Tabung Vertikal -->
                        <div class="flex items-center gap-4">
                            <div class="relative flex h-36 w-16 shrink-0 flex-col justify-end overflow-hidden rounded-[16px] border-[3px] border-[#3c3c3c] bg-[#f7f7f7] p-1">
                                <div class="w-full rounded-[10px] transition-all duration-500 {{ $gajiProgress['persen_tabung'] >= 95 ? 'bg-[#58cc02]' : ($gajiProgress['persen_tabung'] >= 80 ? 'bg-[#ffc800]' : 'bg-[#ff4b4b]') }}"
                                     style="height: {{ $gajiProgress['persen_tabung'] }}%;"></div>
                                <span class="absolute inset-0 flex items-center justify-center font-mono text-xs font-bold text-[#1f3b00] drop-shadow-sm">
                                    {{ number_format($gajiProgress['persen_aktual'], 1) }}%
                                </span>
                            </div>
                            <div class="space-y-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <h3 class="text-base font-bold text-[#3c3c3c]">Tabung Progres Gaji Bulan Ini</h3>
                                    <x-badge variant="blue">{{ $gajiProgress['bulan'] }}</x-badge>
                                </div>
                                <p class="text-xs text-[#525252]">
                                    Target penuh 100%: <span class="font-mono font-semibold">Rp {{ number_format($gajiProgress['target_bersih_100'], 0, ',', '.') }}</span>
                                </p>
                                <p class="font-mono text-xl font-bold text-[#1f3b00] tabular-nums">
                                    Rp {{ number_format($gajiProgress['gaji_bersih'], 0, ',', '.') }}
                                </p>
                                <p class="text-[11px] text-[#777777]">Estimasi gaji bersih berjalan saat ini</p>
                            </div>
                        </div>

                        <!-- Rincian Penambah & Pemotong Tabung -->
                        <div class="grid flex-1 grid-cols-2 gap-3 sm:grid-cols-4">
                            <div class="rounded-[10px] border border-[#e5e5e5] bg-[#f7f7f7] p-3">
                                <p class="text-[11px] text-[#777777]">Gaji Pokok + Jabatan</p>
                                <p class="mt-0.5 font-mono text-xs font-bold text-[#3c3c3c] tabular-nums">Rp {{ number_format($gajiProgress['gaji_pokok'] + $gajiProgress['tunjangan_jabatan'], 0, ',', '.') }}</p>
                            </div>
                            <div class="rounded-[10px] border border-[#58cc02]/40 bg-[#58cc02]/10 p-3">
                                <p class="text-[11px] text-[#1f3b00]">Lembur + Tunj. Shift</p>
                                <p class="mt-0.5 font-mono text-xs font-bold text-[#15803d] tabular-nums">+Rp {{ number_format($gajiProgress['total_lembur'] + $gajiProgress['tunjangan_shift'], 0, ',', '.') }}</p>
                            </div>
                            <div class="rounded-[10px] border border-[#ff4b4b]/40 bg-[#fef2f2] p-3">
                                <p class="text-[11px] text-[#991b1b]">Potongan Absensi</p>
                                <p class="mt-0.5 font-mono text-xs font-bold text-[#b91c1c] tabular-nums">-Rp {{ number_format($gajiProgress['potongan_absensi'], 0, ',', '.') }}</p>
                                <p class="text-[10px] text-[#777777]">Alpha {{ $gajiProgress['hari_alpha'] }} hr · Telat {{ $gajiProgress['menit_telat'] }}m</p>
                            </div>
                            <div class="rounded-[10px] border border-[#e5e5e5] bg-[#f7f7f7] p-3">
                                <p class="text-[11px] text-[#777777]">BPJS + PPh 21</p>
                                <p class="mt-0.5 font-mono text-xs font-bold text-[#525252] tabular-nums">-Rp {{ number_format($gajiProgress['potongan_bpjs'] + $gajiProgress['pph21_bulanan'], 0, ',', '.') }}</p>
                            </div>
                        </div>
                    </div>
                </x-card>
            @endif

            <x-card>
                <div class="mb-4 flex flex-col gap-1 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h3 class="text-sm font-bold text-[#3c3c3c]">Jadwal shift pekan ini</h3>
                        <p class="text-xs text-[#777777] tabular-nums">{{ $pekanMulai->format('d M Y') }} – {{ $pekanSelesai->format('d M Y') }} (Senin sampai Minggu)</p>
                    </div>
                    <a href="{{ route('absensi.index') }}" class="text-xs font-semibold text-[#0284c7] hover:underline">Buka terminal absensi</a>
                </div>
                <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-2 lg:grid-cols-7">
                    @foreach ($jadwalPekan as $item)
                        @php
                            $isToday = $item->tanggal->isToday();
                            $badgeVar = match ($item->status) {
                                'HADIR' => 'green',
                                'TERLAMBAT' => 'yellow',
                                'ALPHA' => 'red',
                                'LIBUR' => 'neutral',
                                default => 'blue',
                            };
                        @endphp
                        <div class="rounded-[10px] border-2 p-3 {{ $isToday ? 'border-[#58cc02] bg-[#58cc02]/10' : 'border-[#e5e5e5] bg-[#f7f7f7]' }}">
                            <div class="flex items-center justify-between gap-1">
                                <span class="text-xs font-bold text-[#3c3c3c]">{{ $item->hari }}</span>
                                <span class="font-mono text-[11px] text-[#777777] tabular-nums">{{ $item->tanggal->format('d/m') }}</span>
                            </div>
                            @if ($item->shift)
                                <p class="mt-2 font-mono text-xs font-bold text-[#3c3c3c]">{{ $item->shift->kode_shift }}</p>
                                <p class="font-mono text-[11px] text-[#525252] tabular-nums">{{ substr($item->shift->jam_masuk, 0, 5) }} – {{ substr($item->shift->jam_pulang, 0, 5) }}</p>
                            @else
                                <p class="mt-2 text-xs font-semibold text-[#777777]">Libur</p>
                                <p class="text-[11px] text-[#777777]">Tidak ada shift</p>
                            @endif
                            <div class="mt-2">
                                <x-badge :variant="$badgeVar">{{ $item->status === 'POLA_TERJADWAL' ? 'TERJADWAL' : $item->status }}</x-badge>
                            </div>
                        </div>
                    @endforeach
                </div>
            </x-card>

            <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
                <x-card>
                    <div class="mb-4 flex items-center justify-between">
                        <h3 class="text-sm font-bold text-[#3c3c3c]">Jadwal shift terakhir</h3>
                        <a href="{{ route('absensi.index') }}" class="text-xs font-semibold text-[#0284c7] hover:underline">Buka terminal</a>
                    </div>
                    <div class="space-y-2.5">
                        @foreach ($jadwalTerbaru as $j)
                            <div class="flex items-center justify-between gap-3 rounded-[10px] border border-[#e5e5e5] px-3.5 py-2.5">
                                <div>
                                    <p class="text-sm font-semibold text-[#3c3c3c] tabular-nums">{{ $j->tanggal_kerja->format('d M Y') }} · {{ $j->shift->kode_shift }}</p>
                                    <p class="text-xs text-[#525252] tabular-nums">{{ $j->waktu_mulai_rencana->format('H:i') }} – {{ $j->waktu_selesai_rencana->format('H:i') }}</p>
                                </div>
                                <x-badge :variant="$j->status_kehadiran === 'HADIR' ? 'green' : ($j->status_kehadiran === 'TERLAMBAT' ? 'yellow' : ($j->status_kehadiran === 'ALPHA' ? 'red' : 'blue'))">
                                    {{ $j->status_kehadiran }}
                                </x-badge>
                            </div>
                        @endforeach
                    </div>
                </x-card>

                <x-card>
                    <div class="mb-4 flex items-center justify-between">
                        <h3 class="text-sm font-bold text-[#3c3c3c]">Riwayat pengajuan cuti</h3>
                        <a href="{{ route('cuti.index') }}" class="text-xs font-semibold text-[#0284c7] hover:underline">Ajukan cuti</a>
                    </div>
                    <div class="space-y-2.5">
                        @forelse ($cutiTerbaru as $c)
                            <div class="flex items-center justify-between gap-3 rounded-[10px] border border-[#e5e5e5] px-3.5 py-2.5">
                                <div class="min-w-0">
                                    <p class="truncate text-sm font-semibold text-[#3c3c3c]">{{ $c->jenisCuti->nama_cuti }}</p>
                                    <p class="text-xs text-[#525252] tabular-nums">{{ $c->tanggal_mulai->format('d M') }} – {{ $c->tanggal_selesai->format('d M Y') }} ({{ $c->jumlah_hari }} hari)</p>
                                </div>
                                <x-badge :variant="$c->status_pengajuan === 'DISETUJUI' ? 'green' : ($c->status_pengajuan === 'MENUNGGU' ? 'yellow' : 'red')">
                                    {{ $c->status_pengajuan }}
                                </x-badge>
                            </div>
                        @empty
                            <p class="text-sm text-[#777777]">Belum ada pengajuan cuti.</p>
                        @endforelse
                    </div>
                </x-card>
            </div>
        @endif

        <!-- Modal Ganti Kata Sandi -->
        <div x-show="passwordModal" x-transition.opacity class="fixed inset-0 z-50 flex items-end justify-center p-0 sm:items-center sm:p-4" style="display: none;">
            <div class="fixed inset-0 bg-[#3c3c3c]/40" @click="passwordModal = false"></div>
            <div class="relative z-10 max-h-[90dvh] w-full max-w-md overflow-y-auto rounded-t-[18px] border-2 border-[#e5e5e5] bg-white p-4 pb-[calc(1.25rem+env(safe-area-inset-bottom))] sm:rounded-[14px] sm:p-6">
                <div class="mb-4 flex items-center justify-between">
                    <div>
                        <h3 class="text-base font-bold text-[#3c3c3c]">Ganti kata sandi</h3>
                        <p class="text-xs text-[#777777]">Akun: <span class="font-mono font-semibold">{{ $user->username }}</span></p>
                    </div>
                    <button type="button" @click="passwordModal = false" class="flex min-h-[44px] min-w-[44px] items-center justify-center rounded-[10px] text-[#525252] hover:bg-[#f7f7f7]" aria-label="Tutup modal">
                        <x-icon name="x" class="h-4 w-4" />
                    </button>
                </div>

                <form method="POST" action="{{ route('password.update') }}" class="space-y-3.5">
                    @csrf
                    @method('PUT')
                    <div>
                        <label for="current_password" class="mb-1 block text-xs font-semibold text-[#3c3c3c]">Kata sandi saat ini</label>
                        <input id="current_password" name="current_password" type="password" required autocomplete="current-password"
                               class="min-h-[44px] w-full rounded-[10px] border-2 border-[#e5e5e5] px-3 text-sm focus:border-[#1cb0f6] focus:outline-none">
                    </div>
                    <div>
                        <label for="new_password" class="mb-1 block text-xs font-semibold text-[#3c3c3c]">Kata sandi baru (minimal 6 karakter)</label>
                        <input id="new_password" name="password" type="password" required minlength="6" autocomplete="new-password"
                               class="min-h-[44px] w-full rounded-[10px] border-2 border-[#e5e5e5] px-3 text-sm focus:border-[#1cb0f6] focus:outline-none">
                    </div>
                    <div>
                        <label for="new_password_confirmation" class="mb-1 block text-xs font-semibold text-[#3c3c3c]">Konfirmasi kata sandi baru</label>
                        <input id="new_password_confirmation" name="password_confirmation" type="password" required minlength="6" autocomplete="new-password"
                               class="min-h-[44px] w-full rounded-[10px] border-2 border-[#e5e5e5] px-3 text-sm focus:border-[#1cb0f6] focus:outline-none">
                    </div>
                    <div class="mt-2 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                        <x-button type="button" variant="secondary" class="w-full sm:w-auto" @click="passwordModal = false">Batal</x-button>
                        <x-button type="submit" variant="primary" class="w-full sm:w-auto">Simpan kata sandi</x-button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-layouts.app>
