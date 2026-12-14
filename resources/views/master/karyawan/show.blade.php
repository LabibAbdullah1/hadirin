<x-layouts.app :title="'Profil: ' . $karyawan->nama_lengkap">
    <div class="space-y-6">
        <!-- Header Profil -->
        <x-card padding="p-6">
            <div class="flex flex-col gap-5 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex items-center gap-4">
                    <div class="flex h-16 w-16 shrink-0 items-center justify-center rounded-[16px] border-b-[4px] border-[#46a302] bg-[#58cc02] text-xl font-bold text-[#1f3b00]">
                        {{ collect(explode(' ', $karyawan->nama_lengkap))->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('') }}
                    </div>
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="font-mono text-xs font-bold text-[#0369a1]">{{ $karyawan->nik_karyawan }}</span>
                            <x-badge :variant="$karyawan->status_karyawan === 'AKTIF' ? 'green' : ($karyawan->status_karyawan === 'CUTI_PANJANG' ? 'yellow' : 'red')">
                                {{ $karyawan->status_karyawan }}
                            </x-badge>
                            @if ($karyawan->akun)
                                <x-badge variant="blue">{{ $karyawan->akun->peran }}</x-badge>
                            @endif
                        </div>
                        <h2 class="mt-1 text-xl font-bold text-[#3c3c3c]">{{ $karyawan->nama_lengkap }}</h2>
                        <p class="text-sm text-[#525252]">{{ $karyawan->jabatan->nama_jabatan }} · {{ $karyawan->unit->nama_unit }}</p>
                    </div>
                </div>

                <div class="flex flex-wrap gap-2 print:hidden">
                    @if ($viewer->isHrAdmin())
                        <a href="{{ route('master.karyawan.index') }}" class="inline-flex min-h-[44px] items-center rounded-[12px] border-2 border-[#e5e5e5] bg-white px-4 text-sm font-semibold text-[#3c3c3c] hover:bg-[#f7f7f7]">
                            Kembali ke daftar
                        </a>
                        <a href="{{ route('master.karyawan.kartu-qr', $karyawan) }}" class="inline-flex min-h-[44px] items-center rounded-[12px] border-b-[3px] border-[#46a302] bg-[#58cc02] px-4 text-sm font-semibold text-[#1f3b00] hover:bg-[#4eb802]">
                            Cetak Kartu QR
                        </a>
                    @else
                        <a href="{{ route('absensi.kartu-saya') }}" class="inline-flex min-h-[44px] items-center rounded-[12px] border-b-[3px] border-[#46a302] bg-[#58cc02] px-4 text-sm font-semibold text-[#1f3b00] hover:bg-[#4eb802]">
                            Kartu ID QR Saya
                        </a>
                    @endif
                </div>
            </div>
        </x-card>

        <!-- Ringkasan Cepat -->
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <x-stat-card label="Masa kerja" :value="$karyawan->masa_kerja_label" :hint="'Masuk ' . $karyawan->tanggal_masuk->format('d M Y')" accent="green" />
            <x-stat-card label="Sisa kuota cuti" :value="($saldoCuti?->sisa_kuota ?? 0) . ' hari'" :hint="'Tahun ' . ($saldoCuti?->tahun ?? date('Y'))" accent="blue" />
            <x-stat-card label="Gaji pokok" :value="'Rp ' . number_format((float) $karyawan->gaji_pokok, 0, ',', '.')" :hint="'PTKP ' . $karyawan->kode_ptkp" accent="yellow" />
            <x-stat-card label="Absensi bulan ini" :value="$absensiBulanIni->whereIn('status_kehadiran', ['HADIR', 'TERLAMBAT'])->count() . ' hari'" :hint="'Terlambat: ' . $absensiBulanIni->where('status_kehadiran', 'TERLAMBAT')->count() . ' · Alpha: ' . $absensiBulanIni->where('status_kehadiran', 'ALPHA')->count()" accent="blue" />
        </div>

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
            <!-- Biodata & Pola Shift -->
            <div class="space-y-6 lg:col-span-1">
                <x-card>
                    <h3 class="mb-3 text-base font-bold text-[#3c3c3c]">Informasi Kepegawaian</h3>
                    <dl class="space-y-2.5 text-sm">
                        <div class="flex justify-between gap-2 border-b border-[#e5e5e5] pb-2">
                            <dt class="text-[#777777]">Email Kantor</dt>
                            <dd class="font-medium text-[#3c3c3c] break-all text-right">{{ $karyawan->email_kantor }}</dd>
                        </div>
                        <div class="flex justify-between gap-2 border-b border-[#e5e5e5] pb-2">
                            <dt class="text-[#777777]">No. HP</dt>
                            <dd class="font-mono text-xs font-semibold text-[#3c3c3c]">{{ $karyawan->no_hp }}</dd>
                        </div>
                        <div class="flex justify-between gap-2 border-b border-[#e5e5e5] pb-2">
                            <dt class="text-[#777777]">No. KTP</dt>
                            <dd class="font-mono text-xs font-semibold text-[#3c3c3c]">{{ $karyawan->no_ktp }}</dd>
                        </div>
                        <div class="flex justify-between gap-2 border-b border-[#e5e5e5] pb-2">
                            <dt class="text-[#777777]">NPWP</dt>
                            <dd class="font-mono text-xs font-semibold text-[#3c3c3c]">{{ $karyawan->npwp ?: '-' }}</dd>
                        </div>
                        <div class="flex justify-between gap-2 border-b border-[#e5e5e5] pb-2">
                            <dt class="text-[#777777]">No. Rekening</dt>
                            <dd class="font-mono text-xs font-semibold text-[#3c3c3c]">{{ $karyawan->no_rekening }}</dd>
                        </div>
                        <div class="flex justify-between gap-2">
                            <dt class="text-[#777777]">Tunjangan Jabatan</dt>
                            <dd class="font-mono text-xs font-semibold text-[#3c3c3c]">Rp {{ number_format((float) $karyawan->jabatan->tunjangan_jabatan, 0, ',', '.') }}</dd>
                        </div>
                    </dl>
                </x-card>

                <x-card class="text-center">
                    <h3 class="mb-2 text-sm font-bold text-[#3c3c3c]">Kartu QR Absensi</h3>
                    <div class="mx-auto flex h-40 w-40 items-center justify-center rounded-[12px] border-2 border-[#e5e5e5] bg-white p-2">
                        <img src="{{ $qrSvg }}" alt="QR {{ $karyawan->nik_karyawan }}" class="h-full w-full object-contain">
                    </div>
                    <p class="mt-2 font-mono text-xs font-semibold text-[#0369a1]">{{ $karyawan->nik_karyawan }}</p>
                </x-card>
            </div>

            <!-- Kehadiran Bulan Ini, Pola Shift, Cuti & Slip Gaji -->
            <div class="space-y-6 lg:col-span-2">
                <x-card>
                    <h3 class="mb-3 text-base font-bold text-[#3c3c3c]">Pola Shift Mingguan</h3>
                    @if ($karyawan->polaJadwal->isEmpty())
                        <p class="text-sm text-[#777777]">Belum ada pola shift mingguan yang ditetapkan.</p>
                    @else
                        @php
                            $hariMap = [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu'];
                        @endphp
                        <div class="grid grid-cols-2 gap-2 sm:grid-cols-4">
                            @foreach ($karyawan->polaJadwal->sortBy('hari_iso') as $pola)
                                <div class="rounded-[10px] border border-[#e5e5e5] bg-[#f7f7f7] p-2.5 text-xs">
                                    <p class="font-bold text-[#3c3c3c]">{{ $hariMap[$pola->hari_iso] ?? $pola->hari_iso }}</p>
                                    <p class="mt-0.5 font-mono text-[11px] text-[#0369a1]">{{ $pola->shift?->kode_shift ?? '-' }}</p>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </x-card>

                <x-card>
                    <h3 class="mb-3 text-base font-bold text-[#3c3c3c]">Riwayat Absensi Bulan Ini</h3>
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-sm">
                            <thead>
                                <tr class="border-b-2 border-[#e5e5e5] text-xs font-semibold text-[#525252]">
                                    <th class="pb-2 pr-3">Tanggal</th>
                                    <th class="pb-2 pr-3">Shift</th>
                                    <th class="pb-2 pr-3">Masuk / Pulang</th>
                                    <th class="pb-2 text-right">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-[#e5e5e5]">
                                @forelse ($absensiBulanIni->take(8) as $j)
                                    <tr>
                                        <td class="py-2 pr-3 font-mono text-xs">{{ $j->tanggal_kerja->format('d M Y') }}</td>
                                        <td class="py-2 pr-3 text-xs">{{ $j->shift->kode_shift }}</td>
                                        <td class="py-2 pr-3 font-mono text-xs">
                                            {{ $j->absensi?->waktu_scan_masuk?->format('H:i') ?? '--:--' }}
                                            –
                                            {{ $j->absensi?->waktu_scan_pulang?->format('H:i') ?? '--:--' }}
                                            @if (($j->absensi?->menit_lembur ?? 0) > 0)
                                                <span class="text-[#15803d]">(+{{ $j->absensi->menit_lembur }}m lembur)</span>
                                            @endif
                                        </td>
                                        <td class="py-2 text-right">
                                            <x-badge :variant="$j->status_kehadiran === 'HADIR' ? 'green' : ($j->status_kehadiran === 'TERLAMBAT' ? 'yellow' : ($j->status_kehadiran === 'ALPHA' ? 'red' : 'blue'))">
                                                {{ $j->status_kehadiran }}
                                            </x-badge>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="py-4 text-center text-sm text-[#777777]">Belum ada jadwal kerja pada bulan ini.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </x-card>

                <x-card>
                    <h3 class="mb-3 text-base font-bold text-[#3c3c3c]">Riwayat Slip Gaji Terakhir</h3>
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-sm">
                            <thead>
                                <tr class="border-b-2 border-[#e5e5e5] text-xs font-semibold text-[#525252]">
                                    <th class="pb-2 pr-3">Periode</th>
                                    <th class="pb-2 pr-3 text-right">Bruto</th>
                                    <th class="pb-2 pr-3 text-right">Gaji Bersih</th>
                                    <th class="pb-2 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-[#e5e5e5]">
                                @forelse ($slipTerbaru as $s)
                                    <tr>
                                        <td class="py-2 pr-3 font-mono text-xs font-semibold">{{ $s->periode->kode_periode }}</td>
                                        <td class="py-2 pr-3 text-right font-mono text-xs tabular-nums">Rp {{ number_format((float) $s->penghasilan_bruto, 0, ',', '.') }}</td>
                                        <td class="py-2 pr-3 text-right font-mono text-xs font-bold tabular-nums">Rp {{ number_format((float) $s->gaji_bersih, 0, ',', '.') }}</td>
                                        <td class="py-2 text-right">
                                            <a href="{{ route('payroll.slip', $s) }}" class="text-xs font-semibold text-[#0369a1] hover:underline">Lihat Slip</a>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="py-4 text-center text-sm text-[#777777]">Belum ada slip gaji yang diterbitkan.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </x-card>
            </div>
        </div>
    </div>
</x-layouts.app>
