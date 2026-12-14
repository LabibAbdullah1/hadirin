@props([
    'code' => '500',
    'title' => 'Terjadi Kesalahan',
    'heading' => 'Ada kendala di sistem',
    'message' => 'Silakan coba beberapa saat lagi atau kembali ke halaman utama.',
    'accent' => 'blue',
])
@php
    $accentStyles = match ($accent) {
        'red' => [
            'badge' => 'border-[#dc2626] bg-[#ff4b4b] text-white',
            'iconWrap' => 'border-[#fca5a5] bg-[#fef2f2] text-[#dc2626]',
        ],
        'yellow' => [
            'badge' => 'border-[#d9a300] bg-[#ffc800] text-[#3c3c3c]',
            'iconWrap' => 'border-[#fde68a] bg-[#fef9c3] text-[#a16207]',
        ],
        'green' => [
            'badge' => 'border-[#46a302] bg-[#58cc02] text-[#1f3b00]',
            'iconWrap' => 'border-[#86efac] bg-[#58cc02]/15 text-[#2b6600]',
        ],
        default => [
            'badge' => 'border-[#0284c7] bg-[#1cb0f6] text-[#073047]',
            'iconWrap' => 'border-[#bae6fd] bg-[#1cb0f6]/15 text-[#0369a1]',
        ],
    };
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $code }} · {{ $title }} - Hadirin HRIS</title>
    @vite(['resources/css/app.css'])
</head>
<body class="min-h-screen bg-[#f7f7f7] text-[#3c3c3c] antialiased">
    <main class="flex min-h-screen items-center justify-center px-4 py-10">
        <div class="w-full max-w-[480px] rounded-[22px] border-2 border-[#e5e5e5] border-b-[5px] bg-white p-7 text-center sm:p-9">
            <!-- Brand Mini -->
            <div class="mb-6 flex items-center justify-center gap-2">
                <span class="flex h-8 w-8 items-center justify-center rounded-[9px] border-b-[3px] border-[#46a302] bg-[#58cc02] text-sm font-bold text-[#1f3b00]">H</span>
                <span class="text-sm font-bold tracking-tight text-[#3c3c3c]">Hadirin HRIS</span>
            </div>

            <!-- Ikon Ilustrasi -->
            <div class="mx-auto mb-5 flex h-24 w-24 items-center justify-center rounded-[24px] border-2 border-b-[4px] {{ $accentStyles['iconWrap'] }}">
                {{ $icon ?? '' }}
            </div>

            <!-- Kode HTTP -->
            <span class="inline-flex items-center rounded-[10px] border-b-[3px] px-3 py-1 font-mono text-xs font-bold tracking-wider {{ $accentStyles['badge'] }}">
                ERROR {{ $code }}
            </span>

            <h1 class="mt-4 text-xl font-bold text-[#3c3c3c] sm:text-2xl">{{ $heading }}</h1>
            <p class="mt-2 text-sm leading-relaxed text-[#525252]">{{ $message }}</p>

            <!-- Tombol Aksi -->
            <div class="mt-7 flex flex-col gap-2.5 sm:flex-row sm:justify-center">
                <button type="button" onclick="window.history.back()"
                        class="inline-flex min-h-[44px] items-center justify-center gap-2 rounded-[12px] border-2 border-[#e5e5e5] border-b-[3px] bg-white px-5 text-sm font-semibold text-[#3c3c3c] transition-colors hover:bg-[#f7f7f7]">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="m15 18-6-6 6-6"/>
                    </svg>
                    <span>Kembali</span>
                </button>
                <a href="{{ auth()->check() ? route('dashboard') : url('/') }}"
                   class="inline-flex min-h-[44px] items-center justify-center gap-2 rounded-[12px] border-b-[3px] border-[#46a302] bg-[#58cc02] px-5 text-sm font-semibold text-[#1f3b00] transition-colors hover:bg-[#52be02]">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M3 10.5 12 3l9 7.5V20a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1z"/>
                    </svg>
                    <span>{{ auth()->check() ? 'Ke Dashboard' : 'Halaman Utama' }}</span>
                </a>
            </div>
        </div>
    </main>
</body>
</html>
