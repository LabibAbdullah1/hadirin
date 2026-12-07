<x-layouts.app title="Rincian Slip Gaji">
    <div class="mx-auto max-w-3xl space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <a href="{{ route('payroll.index', ['periode' => $slipGaji->periode->kode_periode]) }}" class="inline-flex min-h-[44px] items-center rounded-[10px] border-2 border-[#e5e5e5] bg-white px-4 text-sm font-semibold text-[#3c3c3c] hover:bg-[#f7f7f7]">
                Kembali ke daftar
            </a>
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('payroll.slip.pdf', $slipGaji) }}" class="inline-flex min-h-[44px] items-center gap-1.5 rounded-[12px] border-b-[3px] border-[#d9a300] bg-[#ffc800] px-4 text-xs font-semibold text-[#3c3c3c] hover:bg-[#f2be00]">
                    <x-icon name="file" class="h-4 w-4" />
                    <span>Unduh PDF</span>
                </a>
                @if (auth()->user()->isHrAdmin())
                    <form method="POST" action="{{ route('payroll.slip.email', $slipGaji) }}">
                        @csrf
                        <x-button type="submit" variant="blue">Kirim slip ke email</x-button>
                    </form>
                @endif
                <x-badge variant="green">Periode {{ $slipGaji->periode->kode_periode }} · {{ $slipGaji->periode->status_periode }}</x-badge>
            </div>
        </div>

        <x-card padding="p-6">
            <div class="flex flex-col gap-4 border-b-2 border-[#e5e5e5] pb-5 sm:flex-row sm:items-start sm:justify-between">
                <div>
                    <p class="font-mono text-xs text-[#777777]">{{ $slipGaji->karyawan->nik_karyawan }}</p>
                    <h2 class="mt-1 text-xl font-bold text-[#3c3c3c]">{{ $slipGaji->karyawan->nama_lengkap }}</h2>
                    <p class="text-sm text-[#525252]">{{ $slipGaji->karyawan->jabatan->nama_jabatan }} · {{ $slipGaji->karyawan->unit->nama_unit }}</p>
                </div>
                <div class="rounded-[12px] border-2 border-[#58cc02] bg-[#58cc02]/15 px-4 py-3 text-left sm:text-right">
                    <p class="text-xs font-semibold text-[#245200]">Gaji bersih diterima</p>
                    <p class="mt-1 font-mono text-2xl font-bold text-[#1f3b00] tabular-nums">Rp {{ number_format((float) $slipGaji->gaji_bersih, 0, ',', '.') }}</p>
                </div>
            </div>

            <div class="mt-5 grid grid-cols-2 gap-3 sm:grid-cols-4">
                <div class="rounded-[10px] border border-[#e5e5e5] bg-[#f7f7f7] p-3">
                    <p class="text-xs text-[#777777]">Hadir</p>
                    <p class="mt-1 font-mono text-base font-bold tabular-nums">{{ $slipGaji->hari_hadir }} hari</p>
                </div>
                <div class="rounded-[10px] border border-[#e5e5e5] bg-[#f7f7f7] p-3">
                    <p class="text-xs text-[#777777]">Terlambat</p>
                    <p class="mt-1 font-mono text-base font-bold text-[#b45309] tabular-nums">{{ $slipGaji->hari_terlambat }} hari</p>
                </div>
                <div class="rounded-[10px] border border-[#e5e5e5] bg-[#f7f7f7] p-3">
                    <p class="text-xs text-[#777777]">Cuti</p>
                    <p class="mt-1 font-mono text-base font-bold text-[#0369a1] tabular-nums">{{ $slipGaji->hari_cuti }} hari</p>
                </div>
                <div class="rounded-[10px] border border-[#e5e5e5] bg-[#f7f7f7] p-3">
                    <p class="text-xs text-[#777777]">Alpha</p>
                    <p class="mt-1 font-mono text-base font-bold text-[#b91c1c] tabular-nums">{{ $slipGaji->hari_alpha }} hari</p>
                </div>
            </div>

            <div class="mt-6">
                <h3 class="mb-3 text-sm font-bold text-[#3c3c3c]">Rincian komponen gaji (3NF)</h3>
                <div class="divide-y divide-[#e5e5e5] rounded-[12px] border-2 border-[#e5e5e5]">
                    @foreach ($slipGaji->details as $d)
                        <div class="flex items-center justify-between gap-4 px-4 py-3">
                            <div>
                                <p class="text-sm font-semibold text-[#3c3c3c]">{{ $d->komponen->nama_komponen }}</p>
                                <p class="text-xs text-[#777777]">{{ $d->komponen->jenis }} · {{ $d->keterangan }}</p>
                            </div>
                            <span class="font-mono text-sm font-bold tabular-nums {{ $d->komponen->jenis === 'POTONGAN' ? 'text-[#b91c1c]' : 'text-[#245200]' }}">
                                {{ $d->komponen->jenis === 'POTONGAN' ? '-' : '+' }} Rp {{ number_format((float) $d->nominal, 0, ',', '.') }}
                            </span>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="mt-5 rounded-[12px] border-2 border-[#e5e5e5] bg-[#f7f7f7] p-4 text-xs text-[#525252]">
                <p class="font-semibold text-[#3c3c3c]">Metode pembayaran: Transfer Bank (<span class="font-mono">{{ $slipGaji->karyawan->no_rekening }}</span>)</p>
                <p class="mt-1">Gaji ditransfer ke rekening bank terdaftar karyawan ({{ $slipGaji->karyawan->email_kantor }}), kecuali bonus khusus di luar catatan gaji.</p>
            </div>
        </x-card>
    </div>
</x-layouts.app>
