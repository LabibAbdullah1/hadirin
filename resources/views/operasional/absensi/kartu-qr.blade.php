<x-layouts.app title="Kartu ID QR Karyawan">
    <style>
        @media print {
            @page {
                size: 54mm 85.6mm;
                margin: 0;
            }
            html, body {
                width: 54mm;
                height: 85.6mm;
                margin: 0 !important;
                padding: 0 !important;
                background: #ffffff !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
            .print-card-only {
                width: 54mm !important;
                height: 85.6mm !important;
                margin: 0 !important;
                border-radius: 0 !important;
                page-break-inside: avoid;
                break-inside: avoid;
            }
        }
    </style>

    <div class="mx-auto max-w-[340px] space-y-5 print:m-0 print:max-w-none print:space-y-0"
         x-data="{
             downloadingCard: false,
             downloadCardPng() {
                 if (this.downloadingCard) return;
                 this.downloadingCard = true;

                 const W = 638;
                 const H = 1011;
                 const canvas = document.createElement('canvas');
                 canvas.width = W;
                 canvas.height = H;
                 const ctx = canvas.getContext('2d');

                 const qrImg = new Image();
                 qrImg.onload = () => {
                     // Latar kartu putih
                     ctx.fillStyle = '#ffffff';
                     ctx.fillRect(0, 0, W, H);

                     // Header hijau
                     ctx.fillStyle = '#58cc02';
                     ctx.fillRect(0, 0, W, 140);
                     ctx.fillStyle = '#46a302';
                     ctx.fillRect(0, 140, W, 8);

                     // Logo kotak H
                     ctx.fillStyle = '#ffffff';
                     ctx.beginPath();
                     ctx.roundRect(32, 34, 72, 72, 16);
                     ctx.fill();
                     ctx.fillStyle = '#1f3b00';
                     ctx.font = 'bold 38px sans-serif';
                     ctx.textAlign = 'center';
                     ctx.textBaseline = 'middle';
                     ctx.fillText('H', 68, 72);

                     // Teks header
                     ctx.textAlign = 'left';
                     ctx.textBaseline = 'alphabetic';
                     ctx.fillStyle = '#1f3b00';
                     ctx.font = 'bold 30px sans-serif';
                     ctx.fillText('Hadirin HRIS', 124, 66);
                     ctx.fillStyle = 'rgba(31, 59, 0, 0.85)';
                     ctx.font = '600 22px sans-serif';
                     ctx.fillText('Kartu Identitas Karyawan', 124, 98);

                     // Badge ID kuning
                     ctx.fillStyle = '#ffc800';
                     ctx.beginPath();
                     ctx.roundRect(W - 96, 48, 64, 44, 10);
                     ctx.fill();
                     ctx.fillStyle = '#3c3c3c';
                     ctx.font = 'bold 22px monospace';
                     ctx.textAlign = 'center';
                     ctx.textBaseline = 'middle';
                     ctx.fillText('ID', W - 64, 71);

                     // Bingkai QR
                     const qrBoxSize = 390;
                     const qrBoxX = (W - qrBoxSize) / 2;
                     const qrBoxY = 205;
                     ctx.strokeStyle = '#e5e5e5';
                     ctx.lineWidth = 4;
                     ctx.fillStyle = '#ffffff';
                     ctx.beginPath();
                     ctx.roundRect(qrBoxX, qrBoxY, qrBoxSize, qrBoxSize, 24);
                     ctx.fill();
                     ctx.stroke();

                     // Gambar QR tajam tanpa blur
                     ctx.imageSmoothingEnabled = false;
                     ctx.drawImage(qrImg, qrBoxX + 20, qrBoxY + 20, qrBoxSize - 40, qrBoxSize - 40);
                     ctx.imageSmoothingEnabled = true;

                     // Info Karyawan
                     ctx.textAlign = 'center';
                     ctx.textBaseline = 'alphabetic';
                     ctx.fillStyle = '#0369a1';
                     ctx.font = 'bold 26px monospace';
                     ctx.fillText({{ Js::from($karyawan->nik_karyawan) }}, W / 2, 655);

                     ctx.fillStyle = '#3c3c3c';
                     ctx.font = 'bold 34px sans-serif';
                     const nama = {{ Js::from($karyawan->nama_lengkap) }};
                     ctx.fillText(nama.length > 26 ? nama.slice(0, 25) + '…' : nama, W / 2, 712);

                     ctx.fillStyle = '#525252';
                     ctx.font = '600 24px sans-serif';
                     ctx.fillText({{ Js::from($karyawan->jabatan->nama_jabatan) }}, W / 2, 756);

                     ctx.fillStyle = '#777777';
                     ctx.font = '500 22px sans-serif';
                     ctx.fillText({{ Js::from($karyawan->unit->nama_unit) }}, W / 2, 794);

                     // Footer bar
                     ctx.fillStyle = '#e5e5e5';
                     ctx.fillRect(0, H - 84, W, 2);
                     ctx.fillStyle = '#f7f7f7';
                     ctx.fillRect(0, H - 82, W, 82);
                     ctx.fillStyle = '#525252';
                     ctx.font = '600 22px sans-serif';
                     ctx.textBaseline = 'middle';
                     ctx.fillText('Pindai pada Kiosk QR Pos Pabrik', W / 2, H - 41);

                     // Border luar tipis kartu
                     ctx.strokeStyle = '#d4d4d4';
                     ctx.lineWidth = 3;
                     ctx.strokeRect(1.5, 1.5, W - 3, H - 3);

                     const a = document.createElement('a');
                     a.href = canvas.toDataURL('image/png');
                     a.download = {{ Js::from('kartu-id-' . $karyawan->nik_karyawan . '.png') }};
                     a.click();
                     this.downloadingCard = false;
                 };
                 qrImg.onerror = () => {
                     this.downloadingCard = false;
                 };
                 qrImg.src = {{ Js::from($qrSvg) }};
             }
         }">
        <div class="flex flex-wrap items-center justify-between gap-2 print:hidden">
            <a href="{{ url()->previous() }}" class="inline-flex min-h-[44px] items-center rounded-[10px] border-2 border-[#e5e5e5] bg-white px-4 text-sm font-semibold text-[#3c3c3c] hover:bg-[#f7f7f7]">
                Kembali
            </a>
            <div class="flex flex-wrap gap-2">
                <button type="button" @click="downloadCardPng()" :disabled="downloadingCard"
                        class="inline-flex min-h-[44px] items-center rounded-[12px] border-b-[3px] border-[#d9a300] bg-[#ffc800] px-4 text-xs font-semibold text-[#3c3c3c] hover:bg-[#f2be00] disabled:opacity-60">
                    <span x-text="downloadingCard ? 'Menyiapkan...' : 'Unduh Kartu ID (.png)'"></span>
                </button>
                <x-button type="button" variant="primary" onclick="window.print()">
                    Cetak Kartu ID
                </x-button>
            </div>
        </div>

        <!-- Kartu ID Portrait (Rasio CR80 54mm x 85.6mm) -->
        <div class="print-card-only mx-auto flex h-[428px] w-[270px] flex-col justify-between overflow-hidden rounded-[16px] border-2 border-[#e5e5e5] bg-white text-center print:h-[85.6mm] print:w-[54mm] print:rounded-none print:border print:border-[#d4d4d4] print:shadow-none">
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
