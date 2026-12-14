<x-layouts.guest title="Masuk Sistem">
    <div class="mx-auto grid w-full max-w-[960px] grid-cols-1 items-center gap-8 lg:grid-cols-12">
        <!-- Deskripsi Singkat (Samping Kiri pada Layar Besar) -->
        <section class="hidden lg:col-span-6 lg:block">
            <div class="mb-6 flex items-center gap-3">
                <span class="flex h-11 w-11 items-center justify-center rounded-[12px] border-b-[3px] border-[#46a302] bg-[#58cc02] text-base font-bold text-[#1f3b00]">H</span>
                <div>
                    <p class="text-base font-bold text-[#3c3c3c]">Hadirin HRIS</p>
                    <p class="text-xs text-[#777777]">Manufaktur Shift & Penggajian</p>
                </div>
            </div>

            <h1 class="text-2xl font-bold leading-snug text-[#3c3c3c]">
                Sistem absensi shift, cuti, dan penggajian manufaktur
            </h1>
            <p class="mt-3 text-sm leading-relaxed text-[#525252]">
                Mengelola jadwal shift lintas hari, pengajuan dan persetujuan cuti, perhitungan PPh 21 progresif, serta laporan unit kerja dengan validasi langsung di database.
            </p>

            <div class="mt-6 space-y-3">
                <div class="flex items-start gap-3 rounded-[12px] border-2 border-[#e5e5e5] bg-white p-3.5">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-[10px] bg-[#58cc02]/15 text-[#2b6600]">
                        <x-icon name="clock" class="h-[18px] w-[18px]" />
                    </span>
                    <div>
                        <p class="text-sm font-bold text-[#3c3c3c]">Absensi shift lintas hari</p>
                        <p class="text-xs text-[#525252]">Mendukung shift pagi, sore, dan malam hingga H+1 beserta batas toleransi scan.</p>
                    </div>
                </div>

                <div class="flex items-start gap-3 rounded-[12px] border-2 border-[#e5e5e5] bg-white p-3.5">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-[10px] bg-[#ffc800]/25 text-[#5c4300]">
                        <x-icon name="calendar" class="h-[18px] w-[18px]" />
                    </span>
                    <div>
                        <p class="text-sm font-bold text-[#3c3c3c]">Kontrol saldo dan jadwal cuti</p>
                        <p class="text-xs text-[#525252]">Memvalidasi sisa kuota tahunan dan mencegah irisan tanggal sebelum persetujuan.</p>
                    </div>
                </div>

                <div class="flex items-start gap-3 rounded-[12px] border-2 border-[#e5e5e5] bg-white p-3.5">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-[10px] bg-[#1cb0f6]/15 text-[#0369a1]">
                        <x-icon name="wallet" class="h-[18px] w-[18px]" />
                    </span>
                    <div>
                        <p class="text-sm font-bold text-[#3c3c3c]">Penggajian dan laporan terpisah</p>
                        <p class="text-xs text-[#525252]">Periode final terkunci permanen dan data sensitif disamarkan untuk laporan manajer.</p>
                    </div>
                </div>
            </div>
        </section>

        <!-- Form Login -->
        <div class="w-full max-w-[440px] justify-self-center lg:col-span-6 lg:justify-self-end"
             x-data="{
                 username: {{ Js::from(old('username', '')) }},
                 password: '',
                 fillAccount(user) {
                     this.username = user;
                     this.password = 'password';
                 }
             }">
            <x-card padding="p-6 sm:p-8">
                <div class="mb-6 flex items-center gap-3 lg:hidden">
                    <span class="flex h-11 w-11 items-center justify-center rounded-[12px] border-b-[3px] border-[#46a302] bg-[#58cc02] text-base font-bold text-[#1f3b00]">H</span>
                    <div>
                        <p class="text-lg font-bold text-[#3c3c3c]">Hadirin HRIS</p>
                        <p class="text-xs text-[#777777]">Absensi shift, cuti, dan penggajian manufaktur</p>
                    </div>
                </div>

                <div class="mb-5 hidden lg:block">
                    <h2 class="text-lg font-bold text-[#3c3c3c]">Masuk ke akun Anda</h2>
                    <p class="mt-0.5 text-xs text-[#777777]">Gunakan username dan kata sandi yang terdaftar di sistem.</p>
                </div>

                <x-alert />

                <form method="POST" action="{{ route('login.attempt') }}" class="space-y-4">
                    @csrf

                    <div>
                        <label for="username" class="mb-1.5 block text-xs font-semibold text-[#3c3c3c]">Nama pengguna</label>
                        <input id="username" name="username" type="text" x-model="username" required autofocus autocomplete="username"
                               class="min-h-[44px] w-full rounded-[10px] border-2 border-[#e5e5e5] bg-white px-3.5 py-2 text-sm text-[#3c3c3c] focus:border-[#1cb0f6] focus:outline-none"
                               placeholder="Masukkan username">
                    </div>

                    <div>
                        <label for="password" class="mb-1.5 block text-xs font-semibold text-[#3c3c3c]">Kata sandi</label>
                        <input id="password" name="password" type="password" x-model="password" required autocomplete="current-password"
                               class="min-h-[44px] w-full rounded-[10px] border-2 border-[#e5e5e5] bg-white px-3.5 py-2 text-sm text-[#3c3c3c] focus:border-[#1cb0f6] focus:outline-none"
                               placeholder="Masukkan kata sandi">
                    </div>

                    <label class="flex min-h-[44px] cursor-pointer items-center gap-2.5 text-sm text-[#525252]">
                        <input type="checkbox" name="remember" class="h-4 w-4 rounded border-2 border-[#e5e5e5] text-[#58cc02] focus:ring-[#1cb0f6]">
                        <span>Ingat sesi saya</span>
                    </label>

                    <x-button type="submit" variant="primary" class="w-full">
                        Masuk ke sistem
                    </x-button>
                </form>

                @if (app()->environment(['local', 'testing']))
                <div class="mt-6 border-t-2 border-[#e5e5e5] pt-5">
                    <div class="mb-2.5 flex items-center justify-between gap-2">
                        <p class="text-xs font-bold text-[#3c3c3c]">Akun uji (klik untuk isi otomatis)</p>
                        <span class="rounded-[6px] border border-[#e5e5e5] bg-[#f7f7f7] px-2 py-0.5 font-mono text-[11px] text-[#525252]">sandi: password</span>
                    </div>

                    <div class="space-y-2">
                        <button type="button" @click="fillAccount('hr_admin')"
                                class="flex min-h-[44px] w-full items-center justify-between gap-3 rounded-[10px] border-2 border-[#e5e5e5] bg-[#f7f7f7] px-3 py-2 text-left transition-colors hover:border-[#58cc02] hover:bg-white">
                            <div class="min-w-0">
                                <p class="font-mono text-xs font-bold text-[#3c3c3c]">hr_admin</p>
                                <p class="truncate text-[11px] text-[#777777]">Master data, persetujuan cuti, payroll, audit</p>
                            </div>
                            <x-badge variant="green">HR_ADMIN</x-badge>
                        </button>

                        <button type="button" @click="fillAccount('manajer_prod')"
                                class="flex min-h-[44px] w-full items-center justify-between gap-3 rounded-[10px] border-2 border-[#e5e5e5] bg-[#f7f7f7] px-3 py-2 text-left transition-colors hover:border-[#ffc800] hover:bg-white">
                            <div class="min-w-0">
                                <p class="font-mono text-xs font-bold text-[#3c3c3c]">manajer_prod</p>
                                <p class="truncate text-[11px] text-[#777777]">4 laporan unit dengan data tersamarkan</p>
                            </div>
                            <x-badge variant="yellow">MANAJER_UNIT</x-badge>
                        </button>

                        <button type="button" @click="fillAccount('operator_11')"
                                class="flex min-h-[44px] w-full items-center justify-between gap-3 rounded-[10px] border-2 border-[#e5e5e5] bg-[#f7f7f7] px-3 py-2 text-left transition-colors hover:border-[#1cb0f6] hover:bg-white">
                            <div class="min-w-0">
                                <p class="font-mono text-xs font-bold text-[#3c3c3c]">operator_11</p>
                                <p class="truncate text-[11px] text-[#777777]">Terminal absensi, pengajuan cuti, slip pribadi</p>
                            </div>
                            <x-badge variant="blue">KARYAWAN</x-badge>
                        </button>
                    </div>
                </div>
                @endif

                <div class="mt-4 border-t border-[#e5e5e5] pt-3 text-center">
                    <a href="{{ route('kiosk.index') }}" class="inline-flex min-h-[36px] items-center justify-center text-xs font-semibold text-[#0284c7] hover:underline">
                        Buka Terminal Kiosk QR Pos Pabrik (PIN Pos)
                    </a>
                </div>
            </x-card>

            <p class="mt-4 text-center text-[11px] font-medium text-[#777777]">
                Dibuat oleh <span class="font-semibold text-[#3c3c3c]">Leni Wahyuni</span> · NIM <span class="font-mono">2455201035</span> · Fasilkom Unilak
            </p>
        </div>
    </div>
</x-layouts.guest>
