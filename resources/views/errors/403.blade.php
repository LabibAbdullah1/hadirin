@include('errors.layout', [
    'code' => '403',
    'title' => 'Akses Dibatasi',
    'heading' => 'Anda tidak memiliki izin akses',
    'message' => 'Halaman atau tindakan ini khusus untuk peran pengguna tertentu. Silakan kembali atau hubungi HR Admin jika membutuhkan akses.',
    'accent' => 'yellow',
    'icon' => new \Illuminate\Support\HtmlString('
        <svg class="h-12 w-12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>
            <rect x="9" y="11" width="6" height="5" rx="1"/>
            <path d="M10 11V9a2 2 0 1 1 4 0v2"/>
        </svg>
    '),
])
