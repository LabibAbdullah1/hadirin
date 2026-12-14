@props(['title' => 'Dashboard'])
@php
    $user = auth()->user();
    $role = $user?->peran;
    $notifFeed = \App\Support\NotificationFeed::forUser($user);

    $navGroups = [
        [
            'label' => 'Ringkasan',
            'items' => [
                ['label' => 'Dashboard', 'route' => 'dashboard', 'pattern' => 'dashboard', 'icon' => 'home', 'roles' => ['HR_ADMIN', 'MANAJER_UNIT', 'KARYAWAN']],
                ['label' => 'Profil Saya', 'route' => 'profil.saya', 'pattern' => 'profil.saya', 'icon' => 'users', 'roles' => ['HR_ADMIN', 'MANAJER_UNIT', 'KARYAWAN']],
                ['label' => 'Panduan Sistem HR', 'route' => 'panduan.hr', 'pattern' => 'panduan.hr', 'icon' => 'file', 'roles' => ['HR_ADMIN']],
            ],
        ],
        [
            'label' => 'Operasional',
            'items' => [
                ['label' => 'Terminal Absensi', 'route' => 'absensi.index', 'pattern' => 'absensi.index', 'icon' => 'clock', 'roles' => ['HR_ADMIN', 'MANAJER_UNIT', 'KARYAWAN']],
                ['label' => 'Kiosk QR Pabrik', 'route' => 'kiosk.index', 'pattern' => 'kiosk.*', 'icon' => 'clock', 'roles' => ['HR_ADMIN']],
                ['label' => 'Pengajuan Cuti', 'route' => 'cuti.index', 'pattern' => 'cuti.*', 'icon' => 'calendar', 'roles' => ['HR_ADMIN', 'MANAJER_UNIT', 'KARYAWAN']],
                ['label' => 'Payroll & Slip Gaji', 'route' => 'payroll.index', 'pattern' => 'payroll.*', 'icon' => 'wallet', 'roles' => ['HR_ADMIN', 'MANAJER_UNIT', 'KARYAWAN']],
            ],
        ],
        [
            'label' => 'Master Data',
            'items' => [
                ['label' => 'Unit Organisasi', 'route' => 'master.unit.index', 'pattern' => 'master.unit.*', 'icon' => 'building', 'roles' => ['HR_ADMIN']],
                ['label' => 'Jabatan & Pajak', 'route' => 'master.jabatan.index', 'pattern' => 'master.jabatan.*', 'icon' => 'briefcase', 'roles' => ['HR_ADMIN']],
                ['label' => 'Data Karyawan', 'route' => 'master.karyawan.index', 'pattern' => 'master.karyawan.*', 'icon' => 'users', 'roles' => ['HR_ADMIN']],
                ['label' => 'Shift & Jadwal', 'route' => 'master.shift.index', 'pattern' => 'master.shift.*', 'icon' => 'calendar', 'roles' => ['HR_ADMIN']],
                ['label' => 'Hari Libur Nasional', 'route' => 'master.hari-libur.index', 'pattern' => 'master.hari-libur.*', 'icon' => 'calendar', 'roles' => ['HR_ADMIN']],
            ],
        ],
        [
            'label' => 'Laporan & Audit',
            'items' => [
                ['label' => 'Rekap Gaji Unit', 'route' => 'laporan.rekap-unit', 'pattern' => 'laporan.rekap-unit', 'icon' => 'chart', 'roles' => ['HR_ADMIN', 'MANAJER_UNIT']],
                ['label' => 'Peringkat Disiplin', 'route' => 'laporan.peringkat-disiplin', 'pattern' => 'laporan.peringkat-disiplin', 'icon' => 'chart', 'roles' => ['HR_ADMIN', 'MANAJER_UNIT']],
                ['label' => 'Persentase Hadir', 'route' => 'laporan.persentase-kehadiran', 'pattern' => 'laporan.persentase-kehadiran', 'icon' => 'chart', 'roles' => ['HR_ADMIN', 'MANAJER_UNIT']],
                ['label' => 'Tren Gaji Bersih', 'route' => 'laporan.tren-gaji', 'pattern' => 'laporan.tren-gaji', 'icon' => 'chart', 'roles' => ['HR_ADMIN', 'MANAJER_UNIT']],
                ['label' => 'Audit Log', 'route' => 'audit.index', 'pattern' => 'audit.*', 'icon' => 'shield', 'roles' => ['HR_ADMIN']],
            ],
        ],
    ];

    $bottomNav = collect($navGroups)
        ->flatMap(fn ($g) => $g['items'])
        ->filter(fn ($item) => in_array($role, $item['roles'], true))
        ->take(3)
        ->values();
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title }} - Hadirin HRIS</title>
    <x-pwa-head />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[#f7f7f7] text-[#3c3c3c] print:bg-white" x-data="{ mobileMenuOpen: false }">
    <div class="flex min-h-screen">
        <!-- Desktop Sidebar -->
        <aside class="hidden print:hidden lg:sticky lg:top-0 lg:flex lg:h-screen lg:w-[260px] lg:shrink-0 lg:flex-col lg:border-r-2 lg:border-[#e5e5e5] lg:bg-white">
            <div class="flex h-16 shrink-0 items-center gap-3 border-b-2 border-[#e5e5e5] px-4">
                <span class="flex h-8 w-8 items-center justify-center rounded-[10px] border-b-[3px] border-[#46a302] bg-[#58cc02] text-sm font-bold text-[#1f3b00]">H</span>
                <div class="min-w-0">
                    <p class="truncate text-sm font-bold text-[#3c3c3c]">Hadirin HRIS</p>
                    <p class="truncate text-[11px] text-[#777777]">Manufaktur Shift & Gaji</p>
                </div>
            </div>

            <nav class="flex-1 overflow-y-auto px-3 py-3" aria-label="Navigasi utama">
                @foreach ($navGroups as $group)
                    @php
                        $visibleItems = collect($group['items'])->filter(fn ($i) => in_array($role, $i['roles'], true));
                    @endphp
                    @if ($visibleItems->isNotEmpty())
                        <div class="mb-3 last:mb-0">
                            <p class="mb-1 px-2.5 text-[11px] font-semibold text-[#777777]">{{ $group['label'] }}</p>
                            <ul class="space-y-0.5">
                                @foreach ($visibleItems as $item)
                                    @php $active = request()->routeIs($item['pattern']); @endphp
                                    <li>
                                        <a href="{{ route($item['route']) }}"
                                           class="flex min-h-[36px] items-center gap-2.5 rounded-[10px] px-2.5 py-1.5 text-[13px] font-semibold transition-colors {{ $active ? 'border-2 border-[#1cb0f6] bg-[#1cb0f6]/12 text-[#0369a1]' : 'border-2 border-transparent text-[#525252] hover:bg-[#f7f7f7] hover:text-[#3c3c3c]' }}">
                                            <x-icon :name="$item['icon']" class="h-4 w-4 shrink-0" />
                                            <span class="truncate">{{ $item['label'] }}</span>
                                        </a>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                @endforeach
            </nav>

            <div class="shrink-0 border-t-2 border-[#e5e5e5] p-3">
                <div class="mb-2 flex items-center justify-between gap-2 rounded-[10px] border border-[#e5e5e5] bg-[#f7f7f7] px-3 py-2">
                    <p class="truncate text-xs font-semibold text-[#3c3c3c]">{{ $user->username }}</p>
                    <x-badge :variant="$role === 'HR_ADMIN' ? 'green' : ($role === 'MANAJER_UNIT' ? 'yellow' : 'blue')">
                        {{ $role }}
                    </x-badge>
                </div>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="flex min-h-[40px] w-full items-center justify-center gap-2 rounded-[10px] border-2 border-[#e5e5e5] bg-white px-3 py-1.5 text-sm font-semibold text-[#525252] transition-colors hover:border-[#ff4b4b] hover:text-[#b91c1c]">
                        <x-icon name="logout" class="h-4 w-4" />
                        <span>Keluar</span>
                    </button>
                </form>
                <p class="mt-2.5 text-center text-[10px] leading-tight text-[#777777]">
                    Dibuat oleh <span class="font-semibold text-[#3c3c3c]">Leni Wahyuni</span><br>
                    NIM <span class="font-mono">2455201035</span> · Fasilkom Unilak
                </p>
            </div>
        </aside>

        <!-- Main Column -->
        <div class="flex min-w-0 flex-1 flex-col">
            <header class="sticky top-0 z-20 flex h-14 items-center justify-between border-b-2 border-[#e5e5e5] bg-white px-4 print:hidden sm:h-16 sm:px-6">
                <div class="flex min-w-0 items-center gap-3">
                    <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-[8px] border-b-2 border-[#46a302] bg-[#58cc02] text-xs font-bold text-[#1f3b00] lg:hidden">H</span>
                    <h1 class="truncate text-base font-bold text-[#3c3c3c] sm:text-lg">{{ $title }}</h1>
                </div>

                <div class="flex items-center gap-2"
                     x-data="{
                         canInstall: !window.isHadirinPwaInstalled() && !!window.hadirinInstallPrompt,
                         notifOpen: false,
                         unreadCount: {{ $notifFeed['unread_count'] }},
                         toggleNotif() {
                             this.notifOpen = !this.notifOpen;
                             if (this.notifOpen && this.unreadCount > 0) {
                                 this.unreadCount = 0;
                                 fetch('{{ route('notifikasi.baca') }}', {
                                     method: 'POST',
                                     headers: {
                                         'Accept': 'application/json',
                                         'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content
                                     }
                                 }).catch(() => {});
                             }
                         }
                     }"
                     @pwa-install-available.window="if (!window.isHadirinPwaInstalled()) canInstall = true"
                     @pwa-install-done.window="canInstall = false">
                    <button type="button" x-show="canInstall" @click="window.installHadirinPwa()" style="display: none;"
                            class="inline-flex min-h-[40px] items-center gap-1.5 rounded-[10px] border-b-2 border-[#d9a300] bg-[#ffc800] px-3 text-xs font-semibold text-[#3c3c3c] hover:bg-[#f2be00]">
                        <span>Pasang aplikasi</span>
                    </button>

                    <!-- Lonceng Notifikasi -->
                    <div class="relative">
                        <button type="button" @click="toggleNotif()"
                                class="relative inline-flex min-h-[40px] min-w-[40px] items-center justify-center rounded-[10px] border-2 border-[#e5e5e5] bg-white px-2.5 text-[#3c3c3c] hover:border-[#1cb0f6]"
                                aria-label="Notifikasi">
                            <svg class="h-[18px] w-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/>
                                <path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/>
                            </svg>
                            <span x-show="unreadCount > 0" x-text="unreadCount" style="display: none;"
                                  class="absolute -top-1.5 -right-1.5 flex h-5 min-w-[20px] items-center justify-center rounded-full bg-[#ff4b4b] px-1 font-mono text-[10px] font-bold text-white"></span>
                        </button>

                        <div x-show="notifOpen" @click.outside="notifOpen = false" x-transition.opacity style="display: none;"
                             class="absolute right-0 z-40 mt-2 w-80 max-w-[calc(100vw-2rem)] overflow-hidden rounded-[14px] border-2 border-[#e5e5e5] bg-white shadow-lg">
                            <div class="flex items-center justify-between border-b border-[#e5e5e5] bg-[#f7f7f7] px-4 py-2.5">
                                <p class="text-xs font-bold text-[#3c3c3c]">Notifikasi Sistem</p>
                                <x-badge variant="blue">{{ $notifFeed['count'] }} info</x-badge>
                            </div>
                            <div class="max-h-80 divide-y divide-[#e5e5e5] overflow-y-auto">
                                @forelse ($notifFeed['items'] as $n)
                                    <a href="{{ $n['url'] }}" class="block px-4 py-3 transition-colors hover:bg-[#f7f7f7]">
                                        <div class="flex items-start gap-2.5">
                                            <span class="mt-1 h-2.5 w-2.5 shrink-0 rounded-full {{ $n['variant'] === 'green' ? 'bg-[#58cc02]' : ($n['variant'] === 'yellow' ? 'bg-[#ffc800]' : ($n['variant'] === 'red' ? 'bg-[#ff4b4b]' : 'bg-[#1cb0f6]')) }}"></span>
                                            <div class="min-w-0">
                                                <p class="text-xs font-bold text-[#3c3c3c]">{{ $n['title'] }}</p>
                                                <p class="mt-0.5 text-[11px] leading-snug text-[#525252]">{{ $n['desc'] }}</p>
                                            </div>
                                        </div>
                                    </a>
                                @empty
                                    <div class="px-4 py-6 text-center text-xs text-[#777777]">
                                        Tidak ada notifikasi baru saat ini.
                                    </div>
                                @endforelse
                            </div>
                        </div>
                    </div>

                    <a href="{{ route('profil.saya') }}" class="hidden rounded-[8px] border border-[#d9a300] bg-[#ffc800]/25 px-2.5 py-1 text-xs font-semibold text-[#5c4300] hover:bg-[#ffc800]/40 sm:inline-flex">
                        {{ $user->karyawan?->nama_lengkap ?? $user->username }}
                    </a>
                    <button type="button" @click="mobileMenuOpen = true" class="inline-flex min-h-[44px] items-center gap-2 rounded-[12px] border-2 border-[#e5e5e5] bg-white px-3 text-sm font-semibold text-[#3c3c3c] lg:hidden" aria-label="Buka menu navigasi">
                        <x-icon name="menu" class="h-[18px] w-[18px]" />
                        <span>Menu</span>
                    </button>
                </div>
            </header>

            <main class="mx-auto w-full max-w-[1440px] min-w-0 flex-1 px-4 py-4 pb-[calc(5.5rem+env(safe-area-inset-bottom))] print:p-0 sm:px-6 sm:py-6 lg:pb-8">
                <x-alert />
                {{ $slot }}
            </main>
        </div>
    </div>

    <!-- Mobile Bottom Bar -->
    <nav class="fixed inset-x-0 bottom-0 z-30 flex items-center justify-around border-t-2 border-[#e5e5e5] bg-white px-2 pt-1.5 pb-[calc(0.375rem+env(safe-area-inset-bottom))] print:hidden lg:hidden" aria-label="Navigasi cepat">
        @foreach ($bottomNav as $item)
            @php $active = request()->routeIs($item['pattern']); @endphp
            <a href="{{ route($item['route']) }}" class="flex min-h-[44px] min-w-[64px] flex-col items-center justify-center gap-0.5 rounded-[10px] px-2 py-1 text-[11px] font-semibold {{ $active ? 'text-[#0369a1]' : 'text-[#525252]' }}">
                <x-icon :name="$item['icon']" class="h-[18px] w-[18px]" />
                <span class="truncate max-w-[76px]">{{ $item['label'] }}</span>
            </a>
        @endforeach
        <button type="button" @click="mobileMenuOpen = true" class="flex min-h-[44px] min-w-[64px] flex-col items-center justify-center gap-0.5 rounded-[10px] px-2 py-1 text-[11px] font-semibold text-[#525252]">
            <x-icon name="menu" class="h-[18px] w-[18px]" />
            <span>Menu</span>
        </button>
    </nav>

    <!-- Mobile Drawer -->
    <div x-show="mobileMenuOpen" x-transition.opacity class="fixed inset-0 z-40 flex lg:hidden" style="display: none;">
        <div class="fixed inset-0 bg-[#3c3c3c]/40" @click="mobileMenuOpen = false"></div>
        <div class="relative z-10 flex h-full w-[280px] max-w-[85vw] flex-col bg-white border-r-2 border-[#e5e5e5]">
            <div class="flex h-16 shrink-0 items-center justify-between border-b-2 border-[#e5e5e5] px-4">
                <span class="text-sm font-bold text-[#3c3c3c]">Menu Hadirin HRIS</span>
                <button type="button" @click="mobileMenuOpen = false" class="flex min-h-[44px] min-w-[44px] items-center justify-center rounded-[10px] hover:bg-[#f7f7f7]" aria-label="Tutup menu">
                    <x-icon name="x" class="h-5 w-5" />
                </button>
            </div>
            <nav class="flex-1 overflow-y-auto px-3 py-4">
                @foreach ($navGroups as $group)
                    @php
                        $visibleItems = collect($group['items'])->filter(fn ($i) => in_array($role, $i['roles'], true));
                    @endphp
                    @if ($visibleItems->isNotEmpty())
                        <div class="mb-4">
                            <p class="mb-1.5 px-3 text-xs font-semibold text-[#777777]">{{ $group['label'] }}</p>
                            <ul class="space-y-1">
                                @foreach ($visibleItems as $item)
                                    @php $active = request()->routeIs($item['pattern']); @endphp
                                    <li>
                                        <a href="{{ route($item['route']) }}" class="flex min-h-[44px] items-center gap-3 rounded-[12px] px-3 py-2 text-sm font-semibold {{ $active ? 'border-2 border-[#1cb0f6] bg-[#1cb0f6]/12 text-[#0369a1]' : 'text-[#525252]' }}">
                                            <x-icon :name="$item['icon']" class="h-[18px] w-[18px] shrink-0" />
                                            <span>{{ $item['label'] }}</span>
                                        </a>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                @endforeach
            </nav>
            <div class="border-t-2 border-[#e5e5e5] p-4">
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="flex min-h-[44px] w-full items-center justify-center gap-2 rounded-[12px] border-2 border-[#e5e5e5] bg-white px-3 py-2 text-sm font-semibold text-[#b91c1c]">
                        <x-icon name="logout" class="h-[18px] w-[18px]" />
                        <span>Keluar</span>
                    </button>
                </form>
            </div>
        </div>
    </div>
    <x-confirm-modal />
</body>
</html>
