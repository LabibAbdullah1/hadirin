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
        <script src="{{ asset('vendor/html5-qrcode/html5-qrcode.min.js') }}"></script>
        <style>
            #qr-reader {
                aspect-ratio: 4 / 3;
                max-height: 360px;
            }
            #qr-reader video {
                width: 100% !important;
                height: 100% !important;
                object-fit: cover !important;
                border-radius: 10px;
            }
        </style>

        <div class="w-full max-w-4xl space-y-6"
             x-data="{
                 mode: 'MASUK',
                 manualToken: '',
                 busy: false,
                 testWithoutShift: false,
                 cameraActive: false,
                 cameras: [],
                 selectedCameraId: '',
                 scanner: null,
                 lastResult: null,
                 recentScans: [],
                 serverMs: {{ now()->timestamp * 1000 }},
                 serverClock: '',
                 init() {
                     const renderClock = () => {
                         const d = new Date(this.serverMs);
                         this.serverClock = d.toLocaleTimeString('id-ID', { hour12: false, timeZone: 'Asia/Jakarta' }) + ' WIB';
                         this.serverMs += 1000;
                     };
                     renderClock();
                     setInterval(renderClock, 1000);
                     this.$nextTick(() => this.$refs.tokenInput?.focus());
                 },
                 async startCamera() {
                     if (this.cameraActive) return;
                     if (typeof Html5Qrcode === 'undefined') {
                         this.lastResult = { ok: false, message: 'Library pemindai QR belum termuat. Gunakan Scanner USB atau input NIK / ID Karyawan di bawah.' };
                         return;
                     }
                     if (!window.isSecureContext) {
                         this.lastResult = { ok: false, message: 'Kamera browser membutuhkan HTTPS atau localhost. Gunakan Scanner USB atau input NIK / ID Karyawan di bawah.' };
                         return;
                     }
                     try {
                         if (this.cameras.length === 0) {
                             this.cameras = await Html5Qrcode.getCameras();
                         }
                         if (!this.cameras || this.cameras.length === 0) {
                             this.lastResult = { ok: false, message: 'Tidak ada kamera yang terdeteksi di perangkat ini. Gunakan Scanner USB atau input NIK / ID Karyawan.' };
                             return;
                         }
                         if (!this.selectedCameraId) {
                             const backCam = this.cameras.find(c => /back|rear|environment/i.test(c.label));
                             this.selectedCameraId = (backCam || this.cameras[0]).id;
                         }
                         const formats = typeof Html5QrcodeSupportedFormats !== 'undefined'
                             ? [Html5QrcodeSupportedFormats.QR_CODE]
                             : undefined;
                         this.scanner = new Html5Qrcode('qr-reader', formats ? { formatsToSupport: formats, verbose: false } : false);
                         await this.scanner.start(
                             this.selectedCameraId,
                             {
                                 fps: 10,
                                 qrbox: (viewfinderWidth, viewfinderHeight) => {
                                     const edge = Math.max(160, Math.floor(Math.min(viewfinderWidth, viewfinderHeight) * 0.7));
                                     return { width: edge, height: edge };
                                 },
                             },
                             (decodedText) => {
                                 if (!this.busy) {
                                     this.submitScan(decodedText);
                                 }
                             },
                             () => {}
                         );
                         this.cameraActive = true;
                         this.lastResult = null;
                     } catch (e) {
                         this.lastResult = { ok: false, message: 'Gagal mengakses kamera (' + (e?.message || e) + '). Pastikan izin kamera diberikan atau gunakan Scanner USB / input NIK.' };
                     }
                 },
                 async stopCamera() {
                     if (this.scanner && this.cameraActive) {
                         await this.scanner.stop();
                         await this.scanner.clear();
                         this.scanner = null;
                         this.cameraActive = false;
                     }
                 },
                 async playFeedback(ok) {
                     try {
                         if (navigator.vibrate) {
                             navigator.vibrate(ok ? 100 : [80, 60, 80]);
                         }
                         const AudioCtx = window.AudioContext || window.webkitAudioContext;
                         if (!AudioCtx) return;
                         const ctx = new AudioCtx();
                         if (ctx.state === 'suspended') {
                             await ctx.resume();
                         }

                         const playTone = (freq, startOffset, duration, type = 'sine', peakGain = 0.45) => {
                             const osc = ctx.createOscillator();
                             const gain = ctx.createGain();
                             osc.type = type;
                             osc.frequency.setValueAtTime(freq, ctx.currentTime + startOffset);
                             gain.gain.setValueAtTime(0.001, ctx.currentTime + startOffset);
                             gain.gain.exponentialRampToValueAtTime(peakGain, ctx.currentTime + startOffset + 0.015);
                             gain.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + startOffset + duration);
                             osc.connect(gain);
                             gain.connect(ctx.destination);
                             osc.start(ctx.currentTime + startOffset);
                             osc.stop(ctx.currentTime + startOffset + duration);
                         };

                         if (ok) {
                             // Nada chime naik jernih (A5 -> E6) ala Kiosk/POS modern
                             playTone(880, 0, 0.14, 'sine', 0.45);
                             playTone(1318.5, 0.09, 0.28, 'sine', 0.5);
                         } else {
                             playTone(260, 0, 0.14, 'triangle', 0.35);
                             playTone(190, 0.13, 0.2, 'triangle', 0.35);
                         }

                         setTimeout(() => ctx.close().catch(() => {}), 600);
                     } catch (_) {}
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
                             body: JSON.stringify({
                                 qr_token: clean,
                                 mode: this.mode,
                                 test_without_shift: this.testWithoutShift
                             })
                         });
                         const data = await res.json();
                         this.lastResult = data;
                         this.manualToken = '';
                         this.playFeedback(Boolean(data.ok));
                         if (data.ok) {
                             this.recentScans.unshift({ ...data, id: Date.now() });
                             if (this.recentScans.length > 6) this.recentScans.pop();
                         }
                     } catch (err) {
                         this.playFeedback(false);
                         this.lastResult = { ok: false, message: 'Gagal terhubung ke server absensi.' };
                     } finally {
                         setTimeout(() => {
                             this.busy = false;
                             this.$refs.tokenInput?.focus();
                         }, 800);
                     }
                 }
             }">

            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex items-center gap-3">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-[10px] border-b-[3px] border-[#46a302] bg-[#58cc02] text-sm font-bold text-[#1f3b00]">H</span>
                    <div>
                        <h1 class="text-lg font-bold text-[#3c3c3c]">Kiosk QR Pos Pabrik (Terisolasi)</h1>
                        <p class="text-xs text-[#777777]">Jam scan dicatat otomatis oleh server (WIB). Tanpa akses ke menu HR atau penggajian.</p>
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

            @if (app()->environment('local'))
                <div class="flex flex-col gap-2 rounded-[12px] border-2 border-[#ffc800] bg-[#ffc800]/15 px-4 py-3 sm:flex-row sm:items-center sm:justify-between">
                    <label class="flex cursor-pointer items-center gap-2.5 text-xs font-bold text-[#3c3c3c]">
                        <input type="checkbox" x-model="testWithoutShift" class="h-4 w-4 accent-[#58cc02]">
                        <span>Mode Uji QR Lokal (tanpa wajib jadwal shift)</span>
                    </label>
                    <p class="text-[11px] text-[#525252]">
                        Centang untuk tes scan berhasil &amp; suara <em>tiit</em> tanpa jadwal shift. Lepas centang untuk tes penolakan &amp; suara gagal.
                    </p>
                </div>
            @endif

            <template x-if="lastResult">
                <div class="rounded-[12px] border-2 p-4 text-sm font-semibold"
                     :class="lastResult.ok ? 'border-[#58cc02] bg-[#58cc02]/15 text-[#1f3b00]' : 'border-[#ff4b4b] bg-[#fef2f2] text-[#991b1b]'">
                    <p x-text="lastResult.message"></p>
                </div>
            </template>

            <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
                <x-card>
                    <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                        <h3 class="text-sm font-bold text-[#3c3c3c]">Pemindai Kamera</h3>
                        <div class="flex flex-wrap items-center gap-2">
                            <template x-if="cameras.length > 1 && !cameraActive">
                                <x-select width="w-44"
                                          alpineModel="selectedCameraId"
                                          alpineOptions="cameras.map(c => ({ value: String(c.id), label: c.label || 'Kamera' }))"
                                          :searchable="false" />
                            </template>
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

                    <form @submit.prevent="submitScan(manualToken)" class="mt-4 space-y-1.5 border-t border-[#e5e5e5] pt-4">
                            <label class="block text-xs font-semibold text-[#525252]">Input cepat NIK / ID Karyawan (atau Scanner USB)</label>
                            <div class="flex gap-2">
                                <input x-ref="tokenInput" type="text" x-model="manualToken" placeholder="Contoh: EMP20260011 atau 11"
                                       class="min-h-[44px] flex-1 rounded-[10px] border-2 border-[#e5e5e5] px-3 text-sm font-mono">
                                <x-button type="submit" variant="yellow" x-bind:disabled="busy">
                                    <span x-text="busy ? 'Proses...' : 'Proses'"></span>
                                </x-button>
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
