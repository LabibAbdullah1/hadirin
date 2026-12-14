<x-layouts.app title="Pengajuan & Persetujuan Cuti">
    <div class="space-y-6">
        @if ($saldo)
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                <x-stat-card label="Kuota awal tahun {{ $saldo->tahun }}" :value="$saldo->kuota_awal . ' hari'" accent="blue" />
                <x-stat-card label="Kuota terpakai" :value="$saldo->kuota_terpakai . ' hari'" accent="yellow" />
                <x-stat-card label="Sisa kuota tersedia" :value="$saldo->sisa_kuota . ' hari'" accent="green" />
            </div>
        @endif

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
            <x-card class="lg:col-span-1">
                <h2 class="text-base font-bold text-[#3c3c3c]">Ajukan cuti baru</h2>
                <p class="mt-1 text-xs text-[#777777]">Saldo dan tumpang tindih tanggal divalidasi langsung oleh trigger database.</p>

                <form method="POST" action="{{ route('cuti.store') }}" enctype="multipart/form-data" class="mt-4 space-y-3.5"
                      x-data="{
                          mulai: '{{ old('tanggal_mulai', '2026-11-25') }}',
                          selesai: '{{ old('tanggal_selesai', '2026-11-26') }}',
                          jenisId: '{{ old('jenis_cuti_id', $jenisCuti->first()?->jenis_cuti_id) }}',
                          sakitIds: {{ Js::from($jenisCuti->filter(fn ($jc) => str_contains(strtoupper($jc->kode_cuti . ' ' . $jc->nama_cuti), 'SKT') || str_contains(strtoupper($jc->nama_cuti), 'SAKIT'))->pluck('jenis_cuti_id')->map(fn ($id) => (string) $id)->values()->all()) }},
                          get hari() {
                              if (!this.mulai || !this.selesai) return 0;
                              const diff = Math.round((new Date(this.selesai) - new Date(this.mulai)) / 86400000) + 1;
                              return diff > 0 ? diff : 0;
                          },
                          get butuhSuratSakit() {
                              return this.sakitIds.includes(String(this.jenisId)) && this.hari > 1;
                          }
                      }">
                    @csrf
                    @if ($user->isHrAdmin())
                        @php
                            $karyawanOpts = $karyawans->mapWithKeys(fn ($k) => [$k->karyawan_id => "{$k->nik_karyawan} - {$k->nama_lengkap}"])->all();
                        @endphp
                        <div>
                            <label class="mb-1 block text-xs font-semibold">Karyawan</label>
                            <x-select name="karyawan_id" :selected="old('karyawan_id', $user->karyawan_id)" :options="$karyawanOpts" />
                        </div>
                    @endif

                    @php
                        $jenisOpts = $jenisCuti->mapWithKeys(fn ($jc) => [
                            $jc->jenis_cuti_id => $jc->nama_cuti . ($jc->potong_saldo_tahunan ? ' (Potong saldo)' : ' (Tanpa potong saldo)'),
                        ])->all();
                    @endphp
                    <div>
                        <label class="mb-1 block text-xs font-semibold">Jenis cuti</label>
                        <x-select name="jenis_cuti_id" alpineModel="jenisId" :options="$jenisOpts" />
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="mb-1 block text-xs font-semibold">Tanggal mulai</label>
                            <input name="tanggal_mulai" type="date" x-model="mulai" required class="min-h-[44px] w-full rounded-[10px] border-2 border-[#e5e5e5] px-3 text-sm">
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold">Tanggal selesai</label>
                            <input name="tanggal_selesai" type="date" x-model="selesai" required class="min-h-[44px] w-full rounded-[10px] border-2 border-[#e5e5e5] px-3 text-sm">
                        </div>
                    </div>

                    <div class="flex items-center justify-between rounded-[10px] border border-[#e5e5e5] bg-[#f7f7f7] px-3.5 py-2.5 text-xs">
                        <span class="font-semibold text-[#525252]">Durasi terhitung otomatis</span>
                        <span class="font-mono text-sm font-bold text-[#3c3c3c] tabular-nums" x-text="hari + ' hari'">2 hari</span>
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-semibold">Alasan cuti</label>
                        <textarea name="alasan" rows="3" required class="w-full rounded-[10px] border-2 border-[#e5e5e5] p-3 text-sm" placeholder="Tuliskan keperluan cuti">{{ old('alasan') }}</textarea>
                    </div>

                    <div>
                        <label class="mb-1 block text-xs font-semibold">
                            Surat Keterangan Dokter
                            <span x-show="butuhSuratSakit" class="text-[#b91c1c]">(Wajib untuk sakit &gt; 1 hari)</span>
                            <span x-show="!butuhSuratSakit" class="text-[#777777]">(Opsional · PDF/JPG/PNG maks 2 MB)</span>
                        </label>
                        <input name="lampiran_surat_sakit" type="file" accept=".pdf,.jpg,.jpeg,.png" :required="butuhSuratSakit"
                               class="block w-full cursor-pointer rounded-[10px] border-2 border-[#e5e5e5] bg-[#f7f7f7] px-3 py-2 text-xs text-[#3c3c3c]">
                    </div>

                    <x-button type="submit" variant="yellow" class="w-full">Kirim pengajuan cuti</x-button>
                </form>
            </x-card>

            <x-card class="lg:col-span-2">
                <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <h2 class="text-base font-bold text-[#3c3c3c]">Daftar pengajuan cuti</h2>
                    <form method="GET" class="flex gap-2">
                        <x-select name="status" width="w-44" :selected="$statusFilter ?? ''" :options="['' => 'Semua status', 'MENUNGGU' => 'MENUNGGU', 'DISETUJUI' => 'DISETUJUI', 'DITOLAK' => 'DITOLAK']" />
                        <x-button type="submit" variant="secondary">Filter</x-button>
                    </form>
                </div>

                <!-- Reflow Kartu Mobile -->
                <div class="space-y-3 md:hidden">
                    @foreach ($pengajuans as $p)
                        <div class="rounded-[12px] border-2 border-[#e5e5e5] bg-[#f7f7f7] p-4 space-y-2.5">
                            <div class="flex items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <p class="truncate text-sm font-bold text-[#3c3c3c]">{{ $p->karyawan->nama_lengkap }}</p>
                                    <p class="truncate text-xs text-[#777777]">{{ $p->karyawan->unit->nama_unit }}</p>
                                </div>
                                <x-badge :variant="$p->status_pengajuan === 'DISETUJUI' ? 'green' : ($p->status_pengajuan === 'MENUNGGU' ? 'yellow' : 'red')">
                                    {{ $p->status_pengajuan }}
                                </x-badge>
                            </div>
                            <div class="rounded-[8px] border border-[#e5e5e5] bg-white p-2.5 text-xs space-y-1">
                                <p class="font-semibold text-[#3c3c3c]">{{ $p->jenisCuti->nama_cuti }} · <span class="font-mono tabular-nums">{{ $p->jumlah_hari }} hari</span></p>
                                <p class="font-mono text-[#525252] tabular-nums">{{ $p->tanggal_mulai->format('d/m/Y') }} – {{ $p->tanggal_selesai->format('d/m/Y') }}</p>
                                <p class="text-[#525252]">{{ $p->alasan }}</p>
                                @if ($p->lampiran_surat_sakit)
                                    <a href="{{ route('cuti.lampiran', $p) }}" class="inline-block font-semibold text-[#0369a1] hover:underline">Unduh surat dokter</a>
                                @endif
                            </div>
                            @if ($user->isHrAdmin() && $p->status_pengajuan === 'MENUNGGU')
                                <div class="grid grid-cols-2 gap-2 pt-1">
                                    <form method="POST" action="{{ route('cuti.approve', $p) }}">
                                        @csrf
                                        <input type="hidden" name="keputusan" value="DISETUJUI">
                                        <button type="submit" class="min-h-[44px] w-full rounded-[10px] border-b-2 border-[#46a302] bg-[#58cc02] px-3 text-xs font-semibold text-[#1f3b00]">Setujui</button>
                                    </form>
                                    <form method="POST" action="{{ route('cuti.approve', $p) }}">
                                        @csrf
                                        <input type="hidden" name="keputusan" value="DITOLAK">
                                        <button type="submit" class="min-h-[44px] w-full rounded-[10px] border-b-2 border-[#dc2626] bg-[#ff4b4b] px-3 text-xs font-semibold text-white">Tolak</button>
                                    </form>
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>

                <!-- Tabel Desktop -->
                <div class="hidden overflow-x-auto md:block">
                    <table class="w-full min-w-[680px] text-left text-sm">
                        <thead>
                            <tr class="border-b-2 border-[#e5e5e5] text-xs font-semibold text-[#525252]">
                                <th class="pb-3 pr-3">Karyawan</th>
                                <th class="pb-3 pr-3">Jenis & alasan</th>
                                <th class="pb-3 pr-3">Rentang tanggal</th>
                                <th class="pb-3 pr-3 text-right">Hari</th>
                                <th class="pb-3 pr-3">Status</th>
                                @if ($user->isHrAdmin())
                                    <th class="pb-3 text-right">Keputusan HR</th>
                                @endif
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#e5e5e5]">
                            @foreach ($pengajuans as $p)
                                <tr>
                                    <td class="py-3 pr-3">
                                        <p class="font-semibold text-[#3c3c3c]">{{ $p->karyawan->nama_lengkap }}</p>
                                        <p class="text-xs text-[#777777]">{{ $p->karyawan->unit->nama_unit }}</p>
                                    </td>
                                    <td class="py-3 pr-3">
                                        <p class="font-semibold text-[#3c3c3c]">{{ $p->jenisCuti->nama_cuti }}</p>
                                        <p class="text-xs text-[#525252]">{{ $p->alasan }}</p>
                                        @if ($p->lampiran_surat_sakit)
                                            <a href="{{ route('cuti.lampiran', $p) }}" class="mt-0.5 inline-block text-xs font-semibold text-[#0369a1] hover:underline">Unduh surat dokter</a>
                                        @endif
                                    </td>
                                    <td class="py-3 pr-3 font-mono text-xs tabular-nums">{{ $p->tanggal_mulai->format('d/m/Y') }} – {{ $p->tanggal_selesai->format('d/m/Y') }}</td>
                                    <td class="py-3 pr-3 text-right font-mono font-semibold tabular-nums">{{ $p->jumlah_hari }}</td>
                                    <td class="py-3 pr-3">
                                        <x-badge :variant="$p->status_pengajuan === 'DISETUJUI' ? 'green' : ($p->status_pengajuan === 'MENUNGGU' ? 'yellow' : 'red')">
                                            {{ $p->status_pengajuan }}
                                        </x-badge>
                                    </td>
                                    @if ($user->isHrAdmin())
                                        <td class="py-3 text-right">
                                            @if ($p->status_pengajuan === 'MENUNGGU')
                                                <div class="inline-flex gap-1.5">
                                                    <form method="POST" action="{{ route('cuti.approve', $p) }}">
                                                        @csrf
                                                        <input type="hidden" name="keputusan" value="DISETUJUI">
                                                        <button type="submit" class="min-h-[36px] rounded-[8px] border-b-2 border-[#46a302] bg-[#58cc02] px-2.5 text-xs font-semibold text-[#1f3b00]">Setujui</button>
                                                    </form>
                                                    <form method="POST" action="{{ route('cuti.approve', $p) }}">
                                                        @csrf
                                                        <input type="hidden" name="keputusan" value="DITOLAK">
                                                        <button type="submit" class="min-h-[36px] rounded-[8px] border-b-2 border-[#dc2626] bg-[#ff4b4b] px-2.5 text-xs font-semibold text-white">Tolak</button>
                                                    </form>
                                                </div>
                                            @else
                                                <span class="text-xs text-[#777777]">Selesai</span>
                                            @endif
                                        </td>
                                    @endif
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="mt-4">{{ $pengajuans->links() }}</div>
            </x-card>
        </div>
    </div>
</x-layouts.app>
