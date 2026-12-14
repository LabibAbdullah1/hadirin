@include('errors.layout', [
    'code' => '500',
    'title' => 'Gangguan Server',
    'heading' => 'Terjadi kendala pada server',
    'message' => 'Sistem mengalami kesalahan tak terduga saat memproses permintaan Anda. Data tetap aman; silakan muat ulang atau coba beberapa saat lagi.',
    'accent' => 'red',
    'icon' => new \Illuminate\Support\HtmlString('
        <svg class="h-12 w-12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <rect x="2" y="3" width="20" height="7" rx="2"/>
            <rect x="2" y="14" width="20" height="7" rx="2"/>
            <path d="M6 6.5h.01"/>
            <path d="M6 17.5h.01"/>
            <path d="m15 5 4 4"/>
            <path d="m19 5-4 4"/>
        </svg>
    '),
])
