<x-layouts.app title="Payroll & Slip Gaji Bulanan">
    <div class="space-y-6" x-data="{ editPeriodeModal: false }">
        @if ($realtimePayroll)
            <x-card>
                <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <div class="flex items-center gap-2">
                            <h2 class="text-base font-bold text-[#3c3c3c]">Akumulasi Gaji Realtime</h2>
                            <x-badge variant="green">{{ $realtimePayroll['bulan'] }}</x-badge>
                        </div>
                        <p class="text-xs text-[#777777]">Estimasi beban gaji {{ $realtimePayroll['jumlah_karyawan'] }} karyawan aktif sebelum/di luar finalisasi periode.</p>
                    </div>
                    <div class="text-left sm:text-right">
                        <p class="font-mono text-xl font-bold text-[#1f3b00] tabular-nums">Rp {{ number_format($realtimePayroll['total_gaji_bersih'], 0, ',', '.') }}</p>
                        <p class="text-[11px] text-[#525252]">Bruto: Rp {{ number_format($realtimePayroll['total_bruto'], 0, ',', '.') }} · Lembur: +Rp {{ number_format($realtimePayroll['total_lembur'], 0, ',', '.') }} · Potongan: -Rp {{ number_format($realtimePayroll['total_potongan_absensi'], 0, ',', '.') }}</p>
                    </div>
                </div>
            </x-card>
        @elseif ($gajiProgress)
            <x-card>
                <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                    <div class="flex items-center gap-4">
                        <div class="relative flex h-24 w-12 shrink-0 flex-col justify-end overflow-hidden rounded-[12px] border-2 border-[#3c3c3c] bg-[#f7f7f7] p-0.5">
                            <div class="w-full rounded-[8px] {{ $gajiProgress['persen_tabung'] >= 95 ? 'bg-[#58cc02]' : ($gajiProgress['persen_tabung'] >= 80 ? 'bg-[#ffc800]' : 'bg-[#ff4b4b]') }}"
                                 style="height: {{ $gajiProgress['persen_tabung'] }}%;"></div>
                            <span class="absolute inset-0 flex items-center justify-center font-mono text-[10px] font-bold text-[#1f3b00]">{{ number_format($gajiProgress['persen_aktual'], 0) }}%</span>
                        </div>
                        <div>
                            <h2 class="text-base font-bold text-[#3c3c3c]">Tabung Progres Gaji ({{ $gajiProgress['bulan'] }})</h2>
                            <p class="text-xs text-[#525252]">Target 100%: Rp {{ number_format($gajiProgress['target_bersih_100'], 0, ',', '.') }}</p>
                            <p class="mt-0.5 font-mono text-lg font-bold text-[#1f3b00] tabular-nums">Rp {{ number_format($gajiProgress['gaji_bersih'], 0, ',', '.') }}</p>
                        </div>
                    </div>
                    <div class="text-xs space-y-1">
                        <p class="text-[#15803d]">Lembur &amp; Shift: <span class="font-mono font-semibold">+Rp {{ number_format($gajiProgress['total_lembur'] + $gajiProgress['tunjangan_shift'], 0, ',', '.') }}</span></p>
                        <p class="text-[#b91c1c]">Potongan Absensi: <span class="font-mono font-semibold">-Rp {{ number_format($gajiProgress['potongan_absensi'], 0, ',', '.') }}</span></p>
                        <p class="text-[#525252]">BPJS &amp; PPh 21: <span class="font-mono font-semibold">-Rp {{ number_format($gajiProgress['potongan_bpjs'] + $gajiProgress['pph21_bulanan'], 0, ',', '.') }}</span></p>
                    </div>
                </div>
            </x-card>
        @endif

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
            <x-card class="lg:col-span-2">
                <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h2 class="text-base font-bold text-[#3c3c3c]">Periode penggajian</h2>
                        <p class="text-xs text-[#777777]">Periode berstatus FINAL terkunci permanen oleh trigger immutability.</p>
                    </div>
                    <form method="GET" class="flex items-center gap-2">
                        @php
                            $periodeOpts = $periodes->mapWithKeys(fn ($per) => [$per->kode_periode => "{$per->kode_periode} ({$per->status_periode})"])->all();
                        @endphp
                        <x-select name="periode" width="w-48 font-mono" :selected="$selectedPeriode?->kode_periode ?? ''" :options="$periodeOpts" :autoSubmit="true" />
                    </form>
                </div>

                @if ($selectedPeriode)
                    <div class="grid grid-cols-1 gap-4 rounded-[12px] border-2 border-[#e5e5e5] bg-[#f7f7f7] p-4 sm:grid-cols-3">
                        <div>
                            <p class="text-xs text-[#777777]">Status &amp; rentang periode</p>
                            <div class="mt-1 flex flex-wrap items-center gap-2">
                                <x-badge :variant="$selectedPeriode->status_periode === 'FINAL' ? 'green' : 'yellow'">
                                    {{ $selectedPeriode->status_periode }}
                                </x-badge>
                                <span class="font-mono text-[11px] text-[#525252]">
                                    {{ $selectedPeriode->tanggal_awal->format('d/m/Y') }} – {{ $selectedPeriode->tanggal_akhir->format('d/m/Y') }}
                                </span>
                            </div>
                        </div>
                        <div>
                            <p class="text-xs text-[#777777]">Total karyawan digaji</p>
                            <p class="mt-1 font-mono text-base font-bold text-[#3c3c3c] tabular-nums">{{ $selectedPeriode->total_karyawan }}</p>
                        </div>
                        <div>
                            <p class="text-xs text-[#777777]">Total gaji bersih</p>
                            <p class="mt-1 font-mono text-base font-bold text-[#3c3c3c] tabular-nums">Rp {{ number_format((float) $selectedPeriode->total_gaji_bersih, 0, ',', '.') }}</p>
                        </div>
                    </div>

                    @if ($user->isHrAdmin())
                        <div class="mt-4 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                            <form method="POST" action="{{ route('payroll.proses') }}" class="flex flex-col gap-3 sm:flex-row sm:items-end">
                                @csrf
                                <input type="hidden" name="kode_periode" value="{{ $selectedPeriode->kode_periode }}">
                                <div>
                                    <label for="jeda_detik" class="mb-1 block text-xs font-semibold text-[#525252]">Jeda simulasi lock (detik)</label>
                                    <input id="jeda_detik" name="jeda_detik" type="number" min="0" max="15" value="0"
                                           class="min-h-[44px] w-36 rounded-[10px] border-2 border-[#e5e5e5] px-3 text-sm font-mono tabular-nums">
                                </div>
                                <x-button type="submit" variant="{{ $selectedPeriode->status_periode === 'FINAL' ? 'secondary' : 'primary' }}"
                                          :disabled="$selectedPeriode->status_periode === 'FINAL'">
                                    @if ($selectedPeriode->status_periode === 'FINAL')
                                        <x-icon name="lock" class="h-4 w-4" />
                                        <span>Periode sudah FINAL</span>
                                    @else
                                        <span>Proses & finalisasi gaji {{ $selectedPeriode->kode_periode }}</span>
                                    @endif
                                </x-button>
                            </form>

                            @if ($selectedPeriode->status_periode !== 'FINAL')
                                <div class="flex flex-wrap gap-2">
                                    <button type="button" @click="editPeriodeModal = true"
                                            class="inline-flex min-h-[44px] items-center rounded-[12px] border-2 border-[#e5e5e5] bg-white px-3.5 text-xs font-semibold text-[#0369a1] hover:border-[#1cb0f6]">
                                        Edit periode
                                    </button>
                                    <form method="POST" action="{{ route('payroll.periode.destroy', $selectedPeriode) }}"
                                          @submit.prevent="$dispatch('open-confirm', {
                                              form: $el,
                                              title: 'Hapus periode gaji',
                                              message: {{ Js::from("Periode {$selectedPeriode->kode_periode} yang masih {$selectedPeriode->status_periode} akan dihapus.") }},
                                              confirmText: 'Ya, hapus periode'
                                          })">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="inline-flex min-h-[44px] items-center rounded-[12px] border-2 border-[#ff4b4b]/40 bg-[#fef2f2] px-3.5 text-xs font-semibold text-[#b91c1c] hover:border-[#ff4b4b]">
                                            Hapus periode
                                        </button>
                                    </form>
                                </div>
                            @endif

                            @if ($slips->total() > 0)
                                <div class="flex flex-wrap gap-2">
                                    <a href="{{ route('payroll.export-bank', $selectedPeriode) }}"
                                       class="inline-flex min-h-[44px] items-center gap-1.5 rounded-[12px] border-b-[3px] border-[#d9a300] bg-[#ffc800] px-3.5 text-xs font-semibold text-[#3c3c3c] hover:bg-[#f2be00]">
                                        <x-icon name="file" class="h-4 w-4" />
                                        <span>CSV Transfer Bank</span>
                                    </a>
                                    <form method="POST" action="{{ route('payroll.email.batch') }}" x-data="{ sending: false }" @submit="if (sending) { $event.preventDefault(); return; } sending = true;">
                                        @csrf
                                        <input type="hidden" name="kode_periode" value="{{ $selectedPeriode->kode_periode }}">
                                        <x-button type="submit" variant="blue" class="w-full sm:w-auto" x-bind:disabled="sending">
                                            <span x-text="sending ? 'Mengirim ke antrian...' : 'Kirim semua slip (Queue)'"></span>
                                        </x-button>
                                    </form>
                                </div>
                            @endif
                        </div>
                    @endif
                @endif
            </x-card>

            @if ($user->isHrAdmin() && $selectedPeriode && $selectedPeriode->status_periode !== 'FINAL')
                <!-- Modal Edit Periode Gaji (Khusus Non-FINAL) -->
                <div x-show="editPeriodeModal" x-transition.opacity class="fixed inset-0 z-50 flex items-end justify-center p-0 sm:items-center sm:p-4" style="display: none;">
                    <div class="fixed inset-0 bg-[#3c3c3c]/40" @click="editPeriodeModal = false"></div>
                    <div class="relative z-10 w-full max-w-md rounded-t-[18px] border-2 border-[#e5e5e5] bg-white p-5 sm:rounded-[14px] sm:p-6">
                        <div class="mb-4 flex items-center justify-between">
                            <h3 class="text-base font-bold text-[#3c3c3c]">Edit periode gaji ({{ $selectedPeriode->status_periode }})</h3>
                            <button type="button" @click="editPeriodeModal = false" class="flex min-h-[40px] min-w-[40px] items-center justify-center rounded-[10px] text-[#525252] hover:bg-[#f7f7f7]" aria-label="Tutup modal">
                                <x-icon name="x" class="h-4 w-4" />
                            </button>
                        </div>
                        <form method="POST" action="{{ route('payroll.periode.update', $selectedPeriode) }}" class="space-y-3.5">
                            @csrf
                            @method('PUT')
                            <div>
                                <label class="mb-1 block text-xs font-semibold">Kode periode (YYYY-MM)</label>
                                <input name="kode_periode" type="text" value="{{ $selectedPeriode->kode_periode }}" required pattern="\d{4}-\d{2}" class="min-h-[44px] w-full rounded-[10px] border-2 border-[#e5e5e5] px-3 text-sm font-mono">
                            </div>
                            <div class="grid grid-cols-2 gap-3">
                                <div>
                                    <label class="mb-1 block text-xs font-semibold">Tanggal awal</label>
                                    <input name="tanggal_awal" type="date" value="{{ $selectedPeriode->tanggal_awal->format('Y-m-d') }}" required class="min-h-[44px] w-full rounded-[10px] border-2 border-[#e5e5e5] px-3 text-sm">
                                </div>
                                <div>
                                    <label class="mb-1 block text-xs font-semibold">Tanggal akhir</label>
                                    <input name="tanggal_akhir" type="date" value="{{ $selectedPeriode->tanggal_akhir->format('Y-m-d') }}" required class="min-h-[44px] w-full rounded-[10px] border-2 border-[#e5e5e5] px-3 text-sm">
                                </div>
                            </div>
                            <div class="mt-2 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                                <x-button type="button" variant="secondary" class="w-full sm:w-auto" @click="editPeriodeModal = false">Batal</x-button>
                                <x-button type="submit" variant="primary" class="w-full sm:w-auto">Simpan perubahan</x-button>
                            </div>
                        </form>
                    </div>
                </div>
            @endif

            @if ($user->isHrAdmin())
                <x-card class="lg:col-span-1">
                    <h2 class="text-base font-bold text-[#3c3c3c]">Buat periode baru</h2>
                    <form method="POST" action="{{ route('payroll.periode.store') }}" class="mt-4 space-y-3">
                        @csrf
                        <div>
                            <label class="mb-1 block text-xs font-semibold">Kode periode (YYYY-MM)</label>
                            <input name="kode_periode" type="text" placeholder="2026-12" required pattern="\d{4}-\d{2}" class="min-h-[44px] w-full rounded-[10px] border-2 border-[#e5e5e5] px-3 text-sm font-mono">
                        </div>
                        <div class="grid grid-cols-2 gap-2">
                            <div>
                                <label class="mb-1 block text-xs font-semibold">Tanggal awal</label>
                                <input name="tanggal_awal" type="date" required class="min-h-[44px] w-full rounded-[10px] border-2 border-[#e5e5e5] px-2.5 text-xs">
                            </div>
                            <div>
                                <label class="mb-1 block text-xs font-semibold">Tanggal akhir</label>
                                <input name="tanggal_akhir" type="date" required class="min-h-[44px] w-full rounded-[10px] border-2 border-[#e5e5e5] px-2.5 text-xs">
                            </div>
                        </div>
                        <x-button type="submit" variant="yellow" class="w-full">Tambah periode draft</x-button>
                    </form>
                </x-card>
            @endif
        </div>

        <x-card padding="p-4 sm:p-5">
            <h3 class="mb-4 text-base font-bold text-[#3c3c3c]">Daftar slip gaji {{ $selectedPeriode?->kode_periode }}</h3>

            <!-- Reflow Kartu Mobile -->
            <div class="space-y-3 md:hidden">
                @forelse ($slips as $slip)
                    <div class="rounded-[12px] border-2 border-[#e5e5e5] bg-[#f7f7f7] p-4 space-y-2.5">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <p class="truncate text-sm font-bold text-[#3c3c3c]">{{ $slip->karyawan->nama_lengkap }}</p>
                                <p class="font-mono text-xs text-[#777777]">{{ $slip->karyawan->nik_karyawan }} · {{ $slip->karyawan->unit->nama_unit }}</p>
                            </div>
                        </div>
                        <div class="rounded-[8px] border border-[#e5e5e5] bg-white p-2.5 text-xs space-y-1">
                            <div class="flex justify-between">
                                <span class="text-[#777777]">Bruto</span>
                                <span class="font-mono tabular-nums">Rp {{ number_format((float) $slip->penghasilan_bruto, 0, ',', '.') }}</span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-[#777777]">Potongan + PPh 21</span>
                                <span class="font-mono text-[#b91c1c] tabular-nums">-Rp {{ number_format((float) ($slip->potongan_absensi + $slip->potongan_lain + $slip->pph21_bulanan), 0, ',', '.') }}</span>
                            </div>
                            <div class="flex justify-between border-t border-[#e5e5e5] pt-1 font-bold text-[#3c3c3c]">
                                <span>Gaji bersih</span>
                                <span class="font-mono tabular-nums">Rp {{ number_format((float) $slip->gaji_bersih, 0, ',', '.') }}</span>
                            </div>
                        </div>
                        <div class="flex gap-2">
                            <a href="{{ route('payroll.slip', $slip) }}" class="inline-flex min-h-[44px] flex-1 items-center justify-center rounded-[10px] border-2 border-[#e5e5e5] bg-white px-3 text-xs font-semibold text-[#0369a1]">
                                Lihat slip
                            </a>
                            <a href="{{ route('payroll.slip.pdf', $slip) }}" class="inline-flex min-h-[44px] items-center justify-center rounded-[10px] border-2 border-[#e5e5e5] bg-white px-3 text-xs font-semibold text-[#3c3c3c]">
                                PDF
                            </a>
                            @if ($user->isHrAdmin())
                                <form method="POST" action="{{ route('payroll.slip.email', $slip) }}" class="flex-1" x-data="{ sending: false }" @submit="if (sending) { $event.preventDefault(); return; } sending = true;">
                                    @csrf
                                    <button type="submit" :disabled="sending" class="inline-flex min-h-[44px] w-full items-center justify-center rounded-[10px] border-b-2 border-[#0284c7] bg-[#1cb0f6] px-3 text-xs font-semibold text-[#073047] disabled:opacity-60">
                                        <span x-text="sending ? 'Mengirim...' : 'Email'"></span>
                                    </button>
                                </form>
                            @endif
                        </div>
                    </div>
                @empty
                    <p class="py-4 text-center text-sm text-[#777777]">Belum ada slip gaji untuk periode ini.</p>
                @endforelse
            </div>

            <!-- Tabel Desktop -->
            <div class="hidden overflow-x-auto md:block">
                <table class="w-full min-w-[780px] text-left text-sm">
                    <thead>
                        <tr class="border-b-2 border-[#e5e5e5] text-xs font-semibold text-[#525252]">
                            <th class="pb-3 pr-3">Karyawan</th>
                            <th class="pb-3 pr-3">Unit</th>
                            <th class="pb-3 pr-3 text-right">Bruto</th>
                            <th class="pb-3 pr-3 text-right">Potongan</th>
                            <th class="pb-3 pr-3 text-right">PPh 21</th>
                            <th class="pb-3 pr-3 text-right">Gaji bersih</th>
                            <th class="pb-3 text-right">Rincian</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#e5e5e5]">
                        @forelse ($slips as $slip)
                            <tr>
                                <td class="py-3 pr-3">
                                    <p class="font-semibold text-[#3c3c3c]">{{ $slip->karyawan->nama_lengkap }}</p>
                                    <p class="font-mono text-xs text-[#777777]">{{ $slip->karyawan->nik_karyawan }}</p>
                                </td>
                                <td class="py-3 pr-3 text-xs text-[#525252]">{{ $slip->karyawan->unit->nama_unit }}</td>
                                <td class="py-3 pr-3 text-right font-mono text-xs tabular-nums">Rp {{ number_format((float) $slip->penghasilan_bruto, 0, ',', '.') }}</td>
                                <td class="py-3 pr-3 text-right font-mono text-xs tabular-nums">Rp {{ number_format((float) ($slip->potongan_absensi + $slip->potongan_lain), 0, ',', '.') }}</td>
                                <td class="py-3 pr-3 text-right font-mono text-xs tabular-nums">Rp {{ number_format((float) $slip->pph21_bulanan, 0, ',', '.') }}</td>
                                <td class="py-3 pr-3 text-right font-mono font-bold text-[#3c3c3c] tabular-nums">Rp {{ number_format((float) $slip->gaji_bersih, 0, ',', '.') }}</td>
                                <td class="py-3 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-1.5">
                                        <a href="{{ route('payroll.slip', $slip) }}" class="inline-flex min-h-[36px] items-center rounded-[8px] border-2 border-[#e5e5e5] px-3 text-xs font-semibold text-[#0369a1] hover:border-[#1cb0f6]">
                                            Lihat slip
                                        </a>
                                        <a href="{{ route('payroll.slip.pdf', $slip) }}" class="inline-flex min-h-[36px] items-center rounded-[8px] border-2 border-[#e5e5e5] px-2.5 text-xs font-semibold text-[#3c3c3c] hover:bg-[#f7f7f7]">
                                            PDF
                                        </a>
                                        @if ($user->isHrAdmin())
                                            <form method="POST" action="{{ route('payroll.slip.email', $slip) }}" x-data="{ sending: false }" @submit="if (sending) { $event.preventDefault(); return; } sending = true;">
                                                @csrf
                                                <button type="submit" :disabled="sending" class="inline-flex min-h-[36px] items-center rounded-[8px] border-b-2 border-[#0284c7] bg-[#1cb0f6] px-2.5 text-xs font-semibold text-[#073047] hover:bg-[#17a3e6] disabled:opacity-60">
                                                    <span x-text="sending ? 'Mengirim...' : 'Kirim email'"></span>
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="py-6 text-center text-sm text-[#777777]">Belum ada slip gaji untuk periode ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="mt-4">{{ $slips->links() }}</div>
        </x-card>
    </div>
</x-layouts.app>
