<x-layouts.app title="Master Shift & Jadwal">
    @php
        $karyawanOpts = $karyawans->mapWithKeys(fn ($k) => [$k->karyawan_id => "{$k->nik_karyawan} - {$k->nama_lengkap}"])->all();
        $shiftOpts = $shifts->mapWithKeys(fn ($s) => [$s->shift_id => $s->nama_shift])->all();
        $polaShiftOpts = ['' => 'Libur / Tidak dijadwalkan'] + $shiftOpts;
        $filterShiftOpts = ['' => 'Semua shift'] + $shifts->mapWithKeys(fn ($s) => [$s->shift_id => $s->kode_shift])->all();
        $namaHari = [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu'];
    @endphp

    <div class="space-y-6" x-data="{
        showNewShift: false,
        editShiftModal: false,
        editShiftUrl: '',
        shiftForm: { kode_shift: '', nama_shift: '', jam_masuk: '06:00', jam_pulang: '14:00', lintas_hari: '0', tunjangan_shift: 0 },
        openEditShift(url, data) {
            this.editShiftUrl = url;
            this.shiftForm = { ...data };
            this.editShiftModal = true;
        }
    }">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-base font-bold text-[#3c3c3c]">Daftar master shift</h2>
                <p class="text-xs text-[#777777]">Mendukung shift normal dan shift malam lintas hari (H+1).</p>
            </div>
            <x-button type="button" variant="yellow" @click="showNewShift = !showNewShift">
                <x-icon name="plus" class="h-4 w-4" />
                <span>Tambah master shift</span>
            </x-button>
        </div>

        <div x-show="showNewShift" x-transition.opacity style="display: none;">
            <x-card>
                <h3 class="mb-4 text-sm font-bold text-[#3c3c3c]">Buat definisi shift baru</h3>
                <form method="POST" action="{{ route('master.shift.store') }}" class="grid grid-cols-1 gap-3.5 sm:grid-cols-2 lg:grid-cols-6">
                    @csrf
                    <div>
                        <label class="mb-1 block text-xs font-semibold">Kode shift</label>
                        <input name="kode_shift" type="text" value="{{ old('kode_shift') }}" required maxlength="15" class="min-h-[44px] w-full rounded-[10px] border-2 border-[#e5e5e5] px-3 text-sm font-mono uppercase" placeholder="SHIFT-LEMBUR">
                    </div>
                    <div class="lg:col-span-2">
                        <label class="mb-1 block text-xs font-semibold">Nama shift</label>
                        <input name="nama_shift" type="text" value="{{ old('nama_shift') }}" required maxlength="60" class="min-h-[44px] w-full rounded-[10px] border-2 border-[#e5e5e5] px-3 text-sm" placeholder="Shift Khusus (08:00 - 16:00)">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold">Jam masuk</label>
                        <input name="jam_masuk" type="time" value="{{ old('jam_masuk', '08:00') }}" required class="min-h-[44px] w-full rounded-[10px] border-2 border-[#e5e5e5] px-3 text-sm font-mono">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold">Jam pulang</label>
                        <input name="jam_pulang" type="time" value="{{ old('jam_pulang', '16:00') }}" required class="min-h-[44px] w-full rounded-[10px] border-2 border-[#e5e5e5] px-3 text-sm font-mono">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold">Lintas hari</label>
                        <x-select name="lintas_hari" :selected="old('lintas_hari', '0')" :options="['0' => 'Tidak (hari sama)', '1' => 'Ya (H+1)']" />
                    </div>
                    <div class="lg:col-span-2">
                        <label class="mb-1 block text-xs font-semibold">Tunjangan shift (Rp)</label>
                        <input name="tunjangan_shift" type="number" min="0" value="{{ old('tunjangan_shift', 15000) }}" required class="min-h-[44px] w-full rounded-[10px] border-2 border-[#e5e5e5] px-3 text-sm font-mono tabular-nums">
                    </div>
                    <div class="sm:col-span-2 lg:col-span-4 flex items-end justify-end">
                        <x-button type="submit" variant="primary">Simpan master shift</x-button>
                    </div>
                </form>
            </x-card>
        </div>

        <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
            @foreach ($shifts as $s)
                <x-card>
                    <div class="flex items-center justify-between gap-2">
                        <span class="font-mono text-xs font-semibold text-[#525252]">{{ $s->kode_shift }}</span>
                        @if ($s->lintas_hari)
                            <x-badge variant="yellow">Lintas hari (H+1)</x-badge>
                        @else
                            <x-badge variant="blue">Hari sama</x-badge>
                        @endif
                    </div>
                    <h3 class="mt-2 text-sm font-bold text-[#3c3c3c]">{{ $s->nama_shift }}</h3>
                    <p class="mt-1 font-mono text-xs text-[#525252] tabular-nums">
                        {{ substr($s->jam_masuk, 0, 5) }} – {{ substr($s->jam_pulang, 0, 5) }} · Tunjangan Rp {{ number_format((float) $s->tunjangan_shift, 0, ',', '.') }}
                    </p>
                    <div class="mt-3 flex gap-2 border-t border-[#e5e5e5] pt-3">
                        <button type="button"
                                @click="openEditShift({{ Js::from(route('master.shift.update', $s)) }}, {{ Js::from([
                                    'kode_shift' => $s->kode_shift,
                                    'nama_shift' => $s->nama_shift,
                                    'jam_masuk' => substr($s->jam_masuk, 0, 5),
                                    'jam_pulang' => substr($s->jam_pulang, 0, 5),
                                    'lintas_hari' => $s->lintas_hari ? '1' : '0',
                                    'tunjangan_shift' => (int) $s->tunjangan_shift,
                                ]) }})"
                                class="inline-flex min-h-[36px] flex-1 items-center justify-center rounded-[8px] border border-[#e5e5e5] px-2.5 text-xs font-semibold text-[#0369a1] hover:border-[#1cb0f6]">
                            Edit
                        </button>
                        <form method="POST" action="{{ route('master.shift.destroy', $s) }}" class="flex-1"
                              @submit.prevent="$dispatch('open-confirm', {
                                  form: $el,
                                  title: 'Hapus master shift',
                                  message: {{ Js::from("Shift {$s->nama_shift} akan dihapus jika belum digunakan pada jadwal kerja.") }},
                                  confirmText: 'Ya, hapus shift'
                              })">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="inline-flex min-h-[36px] w-full items-center justify-center rounded-[8px] border border-[#e5e5e5] px-2.5 text-xs font-semibold text-[#b91c1c] hover:border-[#ff4b4b]">
                                Hapus
                            </button>
                        </form>
                    </div>
                </x-card>
            @endforeach
        </div>

        <!-- Pola Jadwal Mingguan Otomatis -->
        <x-card>
            <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="text-base font-bold text-[#3c3c3c]">Pola jadwal mingguan otomatis (5–7 hari kerja)</h2>
                    <p class="text-xs text-[#777777]">Atur shift Senin–Minggu satu kali lalu generate otomatis untuk rentang tanggal yang diinginkan.</p>
                </div>
                <form method="GET" class="flex items-center gap-2">
                    <x-select name="pola_karyawan_id" width="w-full sm:w-80" :selected="$selectedKaryawanId" :options="$karyawanOpts" :autoSubmit="true" />
                </form>
            </div>

            <form method="POST" action="{{ route('master.jadwal.mingguan') }}" class="space-y-4">
                @csrf
                <input type="hidden" name="karyawan_id" value="{{ $selectedKaryawanId }}">

                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
                    @foreach ($namaHari as $hariIso => $label)
                        <div class="rounded-[10px] border border-[#e5e5e5] bg-[#f7f7f7] p-3">
                            <label class="mb-1.5 block text-xs font-bold text-[#3c3c3c]">{{ $label }}</label>
                            <x-select name="hari[{{ $hariIso }}]"
                                      :selected="$polaHari[$hariIso] ?? ($hariIso <= 5 ? ($shifts->first()?->shift_id ?? '') : '')"
                                      :options="$polaShiftOpts" />
                        </div>
                    @endforeach
                </div>

                <div class="flex flex-col gap-3 rounded-[10px] border-2 border-[#e5e5e5] bg-[#f7f7f7] p-4 sm:flex-row sm:items-end sm:justify-between">
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div>
                            <label class="mb-1 block text-xs font-semibold">Generate dari tanggal</label>
                            <input name="tanggal_mulai" type="date" value="{{ old('tanggal_mulai', now()->startOfWeek()->toDateString()) }}" required class="min-h-[44px] w-full rounded-[10px] border-2 border-[#e5e5e5] bg-white px-3 text-sm">
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold">Sampai tanggal</label>
                            <input name="tanggal_selesai" type="date" value="{{ old('tanggal_selesai', now()->startOfWeek()->addWeeks(2)->subDay()->toDateString()) }}" required class="min-h-[44px] w-full rounded-[10px] border-2 border-[#e5e5e5] bg-white px-3 text-sm">
                        </div>
                    </div>
                    <x-button type="submit" variant="primary" class="w-full sm:w-auto">Simpan pola & generate jadwal</x-button>
                </div>
            </form>
        </x-card>

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
            <x-card class="lg:col-span-1">
                <h2 class="text-base font-bold text-[#3c3c3c]">Tetapkan jadwal harian</h2>
                <p class="mt-1 text-xs text-[#777777]">Untuk penambahan atau pengecualian 1 tanggal tertentu.</p>
                <form method="POST" action="{{ route('master.jadwal.store') }}" class="mt-4 space-y-3.5">
                    @csrf
                    <div>
                        <label class="mb-1 block text-xs font-semibold">Karyawan</label>
                        <x-select name="karyawan_id" :selected="old('karyawan_id', $karyawans->first()?->karyawan_id)" :options="$karyawanOpts" />
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold">Shift kerja</label>
                        <x-select name="shift_id" :selected="old('shift_id', $shifts->first()?->shift_id)" :options="$shiftOpts" />
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold">Tanggal kerja</label>
                        <input name="tanggal_kerja" type="date" value="{{ old('tanggal_kerja', now()->toDateString()) }}" required class="min-h-[44px] w-full rounded-[10px] border-2 border-[#e5e5e5] px-3 text-sm">
                    </div>
                    <x-button type="submit" variant="secondary" class="w-full">Tetapkan jadwal</x-button>
                </form>
            </x-card>

            <x-card padding="p-4 sm:p-5" class="lg:col-span-2">
                <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <h2 class="text-base font-bold text-[#3c3c3c]">Daftar jadwal shift</h2>
                    <form method="GET" class="flex flex-wrap gap-2">
                        <input name="tanggal" type="date" value="{{ $tanggal }}" class="min-h-[44px] rounded-[10px] border-2 border-[#e5e5e5] px-3 text-sm">
                        <x-select name="shift_id" width="w-full sm:w-44" :selected="$shiftId ?? ''" :options="$filterShiftOpts" />
                        <x-button type="submit" variant="secondary">Filter</x-button>
                    </form>
                </div>

                <!-- Reflow Kartu Mobile -->
                <div class="space-y-3 md:hidden">
                    @foreach ($jadwals as $j)
                        <div class="rounded-[12px] border-2 border-[#e5e5e5] bg-[#f7f7f7] p-4 space-y-2.5">
                            <div class="flex items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <p class="font-mono text-xs font-semibold text-[#525252] tabular-nums">{{ $j->tanggal_kerja->format('Y-m-d') }}</p>
                                    <p class="truncate text-sm font-bold text-[#3c3c3c]">{{ $j->karyawan->nama_lengkap }}</p>
                                    <p class="truncate text-xs text-[#777777]">{{ $j->karyawan->unit->nama_unit }}</p>
                                </div>
                                <x-badge :variant="$j->status_kehadiran === 'HADIR' ? 'green' : ($j->status_kehadiran === 'TERLAMBAT' ? 'yellow' : ($j->status_kehadiran === 'ALPHA' ? 'red' : 'blue'))">
                                    {{ $j->status_kehadiran }}
                                </x-badge>
                            </div>
                            <p class="font-mono text-xs text-[#525252] tabular-nums">
                                {{ $j->shift->kode_shift }} ({{ $j->waktu_mulai_rencana->format('d/m H:i') }} – {{ $j->waktu_selesai_rencana->format('d/m H:i') }})
                            </p>
                            <form method="POST" action="{{ route('master.jadwal.destroy', $j) }}"
                                  @submit.prevent="$dispatch('open-confirm', {
                                      form: $el,
                                      title: 'Hapus jadwal shift',
                                      message: {{ Js::from("Jadwal {$j->karyawan->nama_lengkap} pada {$j->tanggal_kerja->format('d M Y')} akan dihapus.") }},
                                      confirmText: 'Ya, hapus jadwal'
                                  })">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="inline-flex min-h-[44px] w-full items-center justify-center rounded-[10px] border-2 border-[#e5e5e5] bg-white px-3 text-xs font-semibold text-[#b91c1c]">Hapus jadwal</button>
                            </form>
                        </div>
                    @endforeach
                </div>

                <!-- Tabel Desktop -->
                <div class="hidden overflow-x-auto md:block">
                    <table class="w-full min-w-[640px] text-left text-sm">
                        <thead>
                            <tr class="border-b-2 border-[#e5e5e5] text-xs font-semibold text-[#525252]">
                                <th class="pb-3 pr-3">Tanggal</th>
                                <th class="pb-3 pr-3">Karyawan</th>
                                <th class="pb-3 pr-3">Shift & rentang</th>
                                <th class="pb-3 pr-3">Status</th>
                                <th class="pb-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#e5e5e5]">
                            @foreach ($jadwals as $j)
                                <tr>
                                    <td class="py-3 pr-3 font-mono text-xs tabular-nums">{{ $j->tanggal_kerja->format('Y-m-d') }}</td>
                                    <td class="py-3 pr-3">
                                        <p class="font-semibold text-[#3c3c3c]">{{ $j->karyawan->nama_lengkap }}</p>
                                        <p class="text-xs text-[#777777]">{{ $j->karyawan->unit->nama_unit }}</p>
                                    </td>
                                    <td class="py-3 pr-3 font-mono text-xs tabular-nums">
                                        {{ $j->shift->kode_shift }} ({{ $j->waktu_mulai_rencana->format('d/m H:i') }} – {{ $j->waktu_selesai_rencana->format('d/m H:i') }})
                                    </td>
                                    <td class="py-3 pr-3">
                                        <x-badge :variant="$j->status_kehadiran === 'HADIR' ? 'green' : ($j->status_kehadiran === 'TERLAMBAT' ? 'yellow' : ($j->status_kehadiran === 'ALPHA' ? 'red' : 'blue'))">
                                            {{ $j->status_kehadiran }}
                                        </x-badge>
                                    </td>
                                    <td class="py-3 text-right">
                                        <form method="POST" action="{{ route('master.jadwal.destroy', $j) }}"
                                              @submit.prevent="$dispatch('open-confirm', {
                                                  form: $el,
                                                  title: 'Hapus jadwal shift',
                                                  message: {{ Js::from("Jadwal {$j->karyawan->nama_lengkap} pada {$j->tanggal_kerja->format('d M Y')} akan dihapus.") }},
                                                  confirmText: 'Ya, hapus jadwal'
                                              })">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="inline-flex min-h-[36px] items-center rounded-[8px] border border-[#e5e5e5] px-2.5 text-xs font-semibold text-[#525252] hover:border-[#ff4b4b] hover:text-[#b91c1c]">Hapus</button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="mt-4">{{ $jadwals->links() }}</div>
            </x-card>
        </div>

        <!-- Modal Edit Master Shift -->
        <div x-show="editShiftModal" x-transition.opacity class="fixed inset-0 z-50 flex items-end justify-center p-0 sm:items-center sm:p-4" style="display: none;">
            <div class="fixed inset-0 bg-[#3c3c3c]/40" @click="editShiftModal = false"></div>
            <div class="relative z-10 max-h-[90dvh] w-full max-w-md overflow-y-auto rounded-t-[18px] border-2 border-[#e5e5e5] bg-white p-4 pb-[calc(1.25rem+env(safe-area-inset-bottom))] sm:rounded-[14px] sm:p-6">
                <div class="mb-4 flex items-center justify-between">
                    <h3 class="text-base font-bold text-[#3c3c3c]">Ubah master shift</h3>
                    <button type="button" @click="editShiftModal = false" class="flex min-h-[44px] min-w-[44px] items-center justify-center rounded-[10px] text-[#525252] hover:bg-[#f7f7f7]" aria-label="Tutup modal">
                        <x-icon name="x" class="h-4 w-4" />
                    </button>
                </div>

                <form method="POST" :action="editShiftUrl" class="space-y-3.5">
                    @csrf
                    @method('PUT')
                    <div>
                        <label class="mb-1 block text-xs font-semibold">Kode shift</label>
                        <input name="kode_shift" type="text" x-model="shiftForm.kode_shift" required maxlength="15" class="min-h-[44px] w-full rounded-[10px] border-2 border-[#e5e5e5] px-3 text-sm font-mono uppercase">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold">Nama shift</label>
                        <input name="nama_shift" type="text" x-model="shiftForm.nama_shift" required maxlength="60" class="min-h-[44px] w-full rounded-[10px] border-2 border-[#e5e5e5] px-3 text-sm">
                    </div>
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div>
                            <label class="mb-1 block text-xs font-semibold">Jam masuk</label>
                            <input name="jam_masuk" type="time" x-model="shiftForm.jam_masuk" required class="min-h-[44px] w-full rounded-[10px] border-2 border-[#e5e5e5] px-3 text-sm font-mono">
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold">Jam pulang</label>
                            <input name="jam_pulang" type="time" x-model="shiftForm.jam_pulang" required class="min-h-[44px] w-full rounded-[10px] border-2 border-[#e5e5e5] px-3 text-sm font-mono">
                        </div>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold">Lintas hari</label>
                        <x-select name="lintas_hari" alpineModel="shiftForm.lintas_hari" :options="['0' => 'Tidak (hari sama)', '1' => 'Ya (H+1)']" />
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold">Tunjangan shift (Rp)</label>
                        <input name="tunjangan_shift" type="number" min="0" x-model="shiftForm.tunjangan_shift" required class="min-h-[44px] w-full rounded-[10px] border-2 border-[#e5e5e5] px-3 text-sm font-mono tabular-nums">
                    </div>
                    <div class="mt-2 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                        <x-button type="button" variant="secondary" class="w-full sm:w-auto" @click="editShiftModal = false">Batal</x-button>
                        <x-button type="submit" variant="primary" class="w-full sm:w-auto">Simpan perubahan</x-button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-layouts.app>
