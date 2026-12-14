@include('errors.layout', [
    'code' => '404',
    'title' => 'Halaman Tidak Ditemukan',
    'heading' => 'Halaman yang dicari tidak ada',
    'message' => 'Tautan mungkin sudah berubah, dihapus, atau alamat yang diketik salah. Gunakan tombol di bawah untuk kembali ke halaman yang aman.',
    'accent' => 'blue',
    'icon' => new \Illuminate\Support\HtmlString('
        <svg class="h-12 w-12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <circle cx="11" cy="11" r="7"/>
            <path d="m21 21-4.35-4.35"/>
            <path d="M9.5 9.5h3v2.5l-1.5 1"/>
            <path d="M11 15h.01"/>
        </svg>
    '),
])
