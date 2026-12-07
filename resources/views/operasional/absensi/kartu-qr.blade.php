<x-layouts.app title="Kartu ID QR Karyawan">
    <div class="mx-auto max-w-md space-y-5">
        <div class="flex items-center justify-between print:hidden">
            <a href="{{ url()->previous() }}" class="inline-flex min-h-[44px] items-center rounded-[10px] border-2 border-[#e5e5e5] bg-white px-4 text-sm font-semibold text-[#3c3c3c] hover:bg-[#f7f7f7]">
                Kembali
            </a>
            <x-button type="button" variant="primary" onclick="window.print()">
                Cetak Kartu ID
            </x-button>
        </div>

        <x-card padding="p-6" class="text-center">
            <div class="mb-4 flex items-center justify-center gap-2.5">
                <span class="flex h-8 w-8 items-center justify-center rounded-[8px] border-b-2 border-[#46a302] bg-[#58cc02] text-xs font-bold text-[#1f3b00]">H</span>
                <div class="text-left">
                    <p class="text-sm font-bold text-[#3c3c3c]">Hadirin HRIS</p>
                    <p class="text-[11px] text-[#777777]">Kartu Absensi Karyawan</p>
                </div>
            </div>

            <div class="mx-auto my-4 flex h-56 w-56 items-center justify-center rounded-[14px] border-2 border-[#e5e5e5] bg-white p-3">
                <img src="{{ $qrSvg }}" alt="QR Kartu {{ $karyawan->nik_karyawan }}" class="h-full w-full object-contain">
            </div>

            <p class="font-mono text-xs font-bold text-[#0369a1]">{{ $karyawan->nik_karyawan }}</p>
            <h2 class="mt-1 text-lg font-bold text-[#3c3c3c]">{{ $karyawan->nama_lengkap }}</h2>
            <p class="text-xs text-[#525252]">{{ $karyawan->jabatan->nama_jabatan }} · {{ $karyawan->unit->nama_unit }}</p>

            <div class="mt-4 rounded-[10px] border border-[#e5e5e5] bg-[#f7f7f7] px-3 py-2 text-[11px] text-[#525252]">
                Pindai kartu ini pada Tablet Kiosk QR di pos masuk pabrik.
            </div>
            <p class="mt-2 break-all font-mono text-[10px] text-[#777777] print:hidden">{{ $qrToken }}</p>
        </x-card>
    </div>
</x-layouts.app>
