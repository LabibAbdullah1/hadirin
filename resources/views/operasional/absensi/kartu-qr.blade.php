<x-layouts.app title="Kartu ID QR Karyawan">
    <style>
        @media print {
            @page {
                margin: 12mm;
            }
            body {
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
        }
    </style>

    <div class="mx-auto max-w-[300px] space-y-5 print:max-w-none print:space-y-0">
        <div class="flex flex-wrap items-center justify-between gap-2 print:hidden">
            <a href="{{ url()->previous() }}" class="inline-flex min-h-[44px] items-center rounded-[10px] border-2 border-[#e5e5e5] bg-white px-4 text-sm font-semibold text-[#3c3c3c] hover:bg-[#f7f7f7]">
                Kembali
            </a>
            <div class="flex gap-2">
                <a href="{{ $qrSvg }}" download="qr-{{ $karyawan->nik_karyawan }}.png"
                   class="inline-flex min-h-[44px] items-center rounded-[12px] border-b-[3px] border-[#d9a300] bg-[#ffc800] px-4 text-xs font-semibold text-[#3c3c3c] hover:bg-[#f2be00]">
                    Unduh QR (.png)
                </a>
                <x-button type="button" variant="primary" onclick="window.print()">
                    Cetak Kartu ID
                </x-button>
            </div>
        </div>

        <!-- Kartu ID Portrait (Rasio CR80 54mm x 85.6mm) -->
        <div class="mx-auto flex h-[428px] w-[270px] flex-col justify-between overflow-hidden rounded-[16px] border-2 border-[#e5e5e5] bg-white text-center print:h-[85.6mm] print:w-[54mm] print:rounded-[3mm] print:border-[#d4d4d4] print:shadow-none">
            <div class="flex items-center justify-between border-b-4 border-[#46a302] bg-[#58cc02] px-4 py-3 text-left print:border-b-2 print:px-3 print:py-2">
                <div class="flex items-center gap-2">
                    <span class="flex h-7 w-7 items-center justify-center rounded-[7px] bg-white text-xs font-bold text-[#1f3b00] print:h-6 print:w-6 print:text-[10px]">H</span>
                    <div>
                        <p class="text-xs font-bold leading-tight text-[#1f3b00] print:text-[11px]">Hadirin HRIS</p>
                        <p class="text-[10px] font-semibold text-[#1f3b00]/80 print:text-[8px]">Kartu Identitas Karyawan</p>
                    </div>
                </div>
                <span class="rounded-[5px] bg-[#ffc800] px-1.5 py-0.5 font-mono text-[9px] font-bold text-[#3c3c3c] print:text-[8px]">ID</span>
            </div>

            <div class="flex flex-1 flex-col items-center justify-center px-4 py-4 print:px-3 print:py-2.5">
                <div class="mx-auto mb-3.5 flex h-40 w-40 items-center justify-center rounded-[12px] border-2 border-[#e5e5e5] bg-white p-2 print:mb-2.5 print:h-[34mm] print:w-[34mm] print:rounded-[2.5mm] print:p-1.5">
                    <img src="{{ $qrSvg }}" alt="QR Kartu {{ $karyawan->nik_karyawan }}" class="h-full w-full object-contain">
                </div>

                <p class="font-mono text-[11px] font-bold tracking-wide text-[#0369a1] print:text-[9px]">{{ $karyawan->nik_karyawan }}</p>
                <h2 class="mt-0.5 text-base font-bold leading-snug text-[#3c3c3c] print:text-xs">{{ $karyawan->nama_lengkap }}</h2>
                <p class="mt-0.5 text-[11px] font-medium text-[#525252] print:text-[9px]">{{ $karyawan->jabatan->nama_jabatan }}</p>
                <p class="text-[11px] text-[#777777] print:text-[9px]">{{ $karyawan->unit->nama_unit }}</p>
            </div>

            <div class="border-t border-[#e5e5e5] bg-[#f7f7f7] px-3 py-2 text-[10px] font-medium text-[#525252] print:py-1.5 print:text-[8px]">
                Pindai pada Kiosk QR Pos Pabrik
            </div>
        </div>

        <p class="text-center font-mono text-[10px] text-[#777777] break-all print:hidden">{{ $qrToken }}</p>
    </div>
</x-layouts.app>
