<x-layouts.guest title="Kiosk QR Absensi">
    @if (! $unlocked)
        <div class="w-full max-w-[400px]">
            <x-card padding="p-6 sm:p-8">
                <div class="mb-6 flex items-center gap-3">
                    <span class="flex h-11 w-11 items-center justify-center rounded-[12px] border-b-[3px] border-[#d9a300] bg-[#ffc800] text-base font-bold text-[#3c3c3c]">
                        <x-icon name="lock" class="h-5 w-5" />
                    </span>
                    <div>
                        <h1 class="text-lg font-bold text-[#3c3c3c]">Kiosk Pos Pabrik</h1>
                        <p class="text-xs text-[#777777]">Masukkan PIN Pos untuk mengaktifkan pemindai QR</p>
                    </div>
                </div>

                <x-alert />

                <form method="POST" action="{{ route('kiosk.unlock') }}" class="space-y-4">
                    @csrf
                    <div>
                        <label for="pin" class="mb-1.5 block text-xs font-semibold text-[#3c3c3c]">PIN Kiosk Pos</label>
                        <input id="pin" name="pin" type="password" inputmode="numeric" required autofocus
                               class="min-h-[48px] w-full rounded-[10px] border-2 border-[#e5e5e5] bg-white px-3.5 text-center font-mono text-lg tracking-widest text-[#3c3c3c] focus:border-[#1cb0f6] focus:outline-none"
                               placeholder="••••••">
                    </div>

                    <x-button type="submit" variant="primary" class="w-full">
                        Buka Kiosk QR
                    </x-button>
                </form>

                <div class="mt-5 border-t border-[#e5e5e5] pt-4 text-center">
                    <a href="{{ route('login') }}" class="text-xs font-semibold text-[#0284c7] hover:underline">
                        Kembali ke halaman login sistem
                    </a>
                </div>
            </x-card>
        </div>
    @else
        <div class="w-full max-w-4xl space-y-6"
             x-data="{
                 mode: 'MASUK',
                 manualToken: '',
                 busy: false,
                 cameraActive: false,
                 scanner: null,
                 lastResult: null,
                 recentScans: [],
                 serverClock: '',
                 init() {
                     const tick = () => {
                         const now = new Date();
                         this.serverClock = now.toLocaleTimeString('id-ID', { hour12: false });
                     };
                     tick();
                     setInterval(tick, 1000);
                 },
                 async startCamera() {
                     if (this.cameraActive || typeof Html5Qrcode === 'undefined') return;
                     try {
                         this.scanner = new Html5Qrcode('qr-reader');
                         await this.scanner.start(
                             { facingMode: 'environment' },
                             { fps: 10, qrbox: { width: 220, height: 220 } },
                             (decodedText) => {
                                 if (!this.busy) {
                                     this.submitScan(decodedText);
                                 }
                             }
                         );
                         this.cameraActive = true;
                     } catch (e) {
                         this.lastResult = { ok: false, message: 'Kamera tidak tersedia atau izin ditolak. Gunakan input scanner USB di bawah.' };
                     }
                 },
                 async stopCamera() {
                     if (this.scanner && this.cameraActive) {
                         await this.scanner.stop();
                         this.cameraActive = false;
                     }
                 },
                 async submitScan(token) {
                     const clean = String(token || '').trim();
                     if (!clean || this.busy) return;
                     this.busy = true;
                     try {
                         const res = await fetch('{{ route('kiosk.scan') }}', {
                             method: 'POST',
                             headers: {
                                 'Content-Type': 'application/json',
                                 'Accept': 'application/json',
                                 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content
                             },
                             body: JSON.stringify({ qr_token: clean, mode: this.mode })
                         });
                         const data = await res.json();
                         this.lastResult = data;
                         this.manualToken = '';
                         if (data.ok) {
                             this.recentScans.unshift({ ...data, id: Date.now() });
                             if (this.recentScans.length > 6) this.recentScans.pop();
                         }
                     } catch (err) {
                         this.lastResult = { ok: false, message: 'Gagal terhubung ke server absensi.' };
                     } finally {
                         setTimeout(() => { this.busy = false; }, 1200);
                     }
                 }
             }">

            <script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>

            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex items-center gap-3">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-[10px] border-b-[3px] border-[#46a302] bg-[#58cc02] text-sm font-bold text-[#1f3b00]">H</span>
                    <div>
                        <h1 class="text-lg font-bold text-[#3c3c3c]">Kiosk QR Pos Pabrik (Terisolasi)</h1>
                        <p class="text-xs text-[#777777]">Jam scan dicatat otomatis oleh server. Tanpa akses ke menu HR atau penggajian.</p>
                    </div>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <span class="rounded-[10px] border-2 border-[#e5e5e5] bg-white px-3.5 py-2 font-mono text-sm font-bold text-[#3c3c3c] tabular-nums" x-text="serverClock"></span>
                    <form method="POST" action="{{ route('kiosk.lock') }}">
                        @csrf
                        <x-button type="submit" variant="secondary">
                            <x-icon name="lock" class="h-4 w-4" />
                            <span>Kunci Kiosk</span>
                        </x-button>
                    </form>
                </div>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <button type="button" @click="mode = 'MASUK'"
                        class="min-h-[52px] rounded-[12px] border-2 px-4 text-sm font-bold transition-colors"
                        :class="mode === 'MASUK' ? 'border-[#46a302] bg-[#58cc02] text-[#1f3b00]' : 'border-[#e5e5e5] bg-white text-[#525252]'">
                    Mode: Scan Masuk
                </button>
                <button type="button" @click="mode = 'PULANG'"
                        class="min-h-[52px] rounded-[12px] border-2 px-4 text-sm font-bold transition-colors"
                        :class="mode === 'PULANG' ? 'border-[#0284c7] bg-[#1cb0f6] text-[#073047]' : 'border-[#e5e5e5] bg-white text-[#525252]'">
                    Mode: Scan Pulang
                </button>
            </div>

            <template x-if="lastResult">
                <div class="rounded-[12px] border-2 p-4 text-sm font-semibold"
                     :class="lastResult.ok ? 'border-[#58cc02] bg-[#58cc02]/15 text-[#1f3b00]' : 'border-[#ff4b4b] bg-[#fef2f2] text-[#991b1b]'">
                    <p x-text="lastResult.message"></p>
                </div>
            </template>

            <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
                <x-card>
                    <div class="mb-3 flex items-center justify-between">
                        <h3 class="text-sm font-bold text-[#3c3c3c]">Pemindai Kamera</h3>
                        <div class="flex gap-2">
                            <button type="button" x-show="!cameraActive" @click="startCamera()"
                                    class="min-h-[38px] rounded-[8px] border-b-2 border-[#46a302] bg-[#58cc02] px-3 text-xs font-semibold text-[#1f3b00]">
                                Aktifkan kamera
                            </button>
                            <button type="button" x-show="cameraActive" @click="stopCamera()" style="display: none;"
                                    class="min-h-[38px] rounded-[8px] border border-[#e5e5e5] bg-white px-3 text-xs font-semibold text-[#b91c1c]">
                                Matikan kamera
                            </button>
                        </div>
                    </div>

                    <div id="qr-reader" class="min-h-[240px] w-full overflow-hidden rounded-[12px] border-2 border-dashed border-[#e5e5e5] bg-[#f7f7f7]"></div>

                    <form @submit.prevent="submitScan(manualToken)" class="mt-4 space-y-2">
                        <label class="block text-xs font-semibold text-[#525252]">Atau tempelkan token QR / Scanner USB (otomatis Enter)</label>
                        <div class="flex gap-2">
                            <input type="text" x-model="manualToken" placeholder="HRIS-QR|11|EMP-2026-0011|..."
                                   class="min-h-[44px] flex-1 rounded-[10px] border-2 border-[#e5e5e5] px-3 text-xs font-mono">
                            <x-button type="submit" variant="yellow">Proses</x-button>
                        </div>
                    </form>
                </x-card>

                <x-card>
                    <h3 class="mb-3 text-sm font-bold text-[#3c3c3c]">Log scan sesi ini</h3>
                    <div class="space-y-2.5">
                        <template x-for="item in recentScans" :key="item.id">
                            <div class="flex items-center justify-between gap-3 rounded-[10px] border border-[#e5e5e5] bg-[#f7f7f7] px-3.5 py-2.5">
                                <div class="min-w-0">
                                    <p class="truncate text-sm font-bold text-[#3c3c3c]" x-text="item.karyawan.nama"></p>
                                    <p class="font-mono text-xs text-[#525252]" x-text="item.karyawan.nik + ' · ' + item.waktu"></p>
                                </div>
                                <x-badge variant="green"><span x-text="item.mode"></span></x-badge>
                            </div>
                        </template>
                        <p x-show="recentScans.length === 0" class="text-sm text-[#777777]">Belum ada kartu yang dipindai pada sesi ini.</p>
                    </div>
                </x-card>
            </div>
        </div>
    @endif
</x-layouts.guest>
