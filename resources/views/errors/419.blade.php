@include('errors.layout', [
    'code' => '419',
    'title' => 'Sesi Kedaluwarsa',
    'heading' => 'Sesi halaman telah habis',
    'message' => 'Demi keamanan, formulir kedaluwarsa karena terlalu lama tidak aktif. Silakan muat ulang halaman lalu coba kirim kembali.',
    'accent' => 'yellow',
    'icon' => new \Illuminate\Support\HtmlString('
        <svg class="h-12 w-12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M5 22h14"/>
            <path d="M5 2h14"/>
            <path d="M17 22v-4.172a2 2 0 0 0-.586-1.414L12 12l-4.414 4.414A2 2 0 0 0 7 17.828V22"/>
            <path d="M7 2v4.172a2 2 0 0 0 .586 1.414L12 12l4.414-4.414A2 2 0 0 0 17 6.172V2"/>
        </svg>
    '),
])
