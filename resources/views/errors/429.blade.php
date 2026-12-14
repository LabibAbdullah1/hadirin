@include('errors.layout', [
    'code' => '429',
    'title' => 'Terlalu Banyak Permintaan',
    'heading' => 'Mohon tunggu sebentar',
    'message' => 'Terlalu banyak permintaan dikirim dalam waktu singkat. Sistem menahan sementara untuk menjaga keamanan dan stabilitas server.',
    'accent' => 'red',
    'icon' => new \Illuminate\Support\HtmlString('
        <svg class="h-12 w-12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M12 14v4"/>
            <path d="M12 2a10 10 0 1 0 10 10"/>
            <path d="M16 12a4 4 0 1 1-8 0 4 4 0 0 1 8 0Z"/>
            <path d="M18 4v4h4"/>
            <path d="M22 4 17 9"/>
        </svg>
    '),
])
