<x-layouts.app title="Panduan Sistem untuk HR">
    <div class="space-y-6">
        <!-- Pengantar Utama -->
        <x-card padding="p-6 sm:p-7">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div class="space-y-2">
                    <div class="flex flex-wrap items-center gap-2">
                        <x-badge variant="green">Panduan Lengkap HR</x-badge>
                        <x-badge variant="blue">Hadirin HRIS</x-badge>
                    </div>
                    <h2 class="text-xl font-bold text-[#3c3c3c] sm:text-2xl">Cara Kerja Sistem Hadirin dari Awal hingga Penggajian</h2>
                    <p class="max-w-3xl text-sm leading-relaxed text-[#525252]">
                        Halaman ini merangkum seluruh alur kerja aplikasi Hadirin dengan bahasa operasional sehari-hari—mulai dari menyiapkan data karyawan, mengatur jadwal shift, mencatat kehadiran di pos pabrik, mengelola cuti, hingga menerbitkan slip gaji dan laporan bulanan.
                    </p>
                </div>
                <div class="shrink-0 print:hidden">
                    <x-button type="button" variant="secondary" onclick="window.print()">
                        Cetak Panduan
                    </x-button>
                </div>
            </div>
        </x-card>

        <!-- Peran Pengguna -->
        <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
            <x-card>
                <div class="mb-2 flex items-center gap-2">
                    <x-badge variant="green">HR Admin</x-badge>
                </div>
                <h3 class="text-base font-bold text-[#3c3c3c]">Pengelola Utama Sistem</h3>
                <p class="mt-1.5 text-sm leading-relaxed text-[#525252]">
                    Mengatur seluruh data dasar (unit, jabatan, karyawan, shift, hari libur), menyetujui cuti, memproses penggajian bulanan, mengirim slip gaji, serta memantau seluruh laporan dan catatan aktivitas.
                </p>
            </x-card>

            <x-card>
                <div class="mb-2 flex items-center gap-2">
                    <x-badge variant="yellow">Manajer Unit</x-badge>
                </div>
                <h3 class="text-base font-bold text-[#3c3c3c]">Pemantau Kinerja Unit</h3>
                <p class="mt-1.5 text-sm leading-relaxed text-[#525252]">
                    Berfokus pada pemantauan laporan: rekap gaji per unit, peringkat kedisiplinan karyawan, persentase kehadiran, dan tren biaya gaji tanpa mengubah data master atau memproses gaji.
                </p>
            </x-card>

            <x-card>
                <div class="mb-2 flex items-center gap-2">
                    <x-badge variant="blue">Karyawan</x-badge>
                </div>
                <h3 class="text-base font-bold text-[#3c3c3c]">Pengguna Mandiri</h3>
                <p class="mt-1.5 text-sm leading-relaxed text-[#525252]">
                    Dapat melihat jadwal dan riwayat absensi pribadi, menampilkan Kartu ID QR miliknya, mengajukan permohonan cuti, serta melihat dan mengunduh slip gaji pribadinya sendiri.
                </p>
            </x-card>
        </div>

        <!-- 5 Tahap Alur Kerja HR -->
        <x-card padding="p-6 sm:p-7">
            <h3 class="text-lg font-bold text-[#3c3c3c]">Alur Kerja Utama dari Bulan ke Bulan</h3>
            <p class="mt-1 text-sm text-[#777777]">Ikuti urutan berikut agar perhitungan kehadiran, lembur, dan gaji berjalan otomatis tanpa koreksi manual.</p>

            <div class="mt-5 grid grid-cols-1 gap-4 lg:grid-cols-2">
                <!-- Tahap 1 -->
                <div class="rounded-[14px] border-2 border-[#e5e5e5] bg-[#f7f7f7] p-5">
                    <div class="mb-2 flex items-center justify-between gap-2">
                        <span class="rounded-[8px] bg-[#58cc02] px-2.5 py-1 text-xs font-bold text-[#1f3b00]">Langkah 1 · Persiapan Awal</span>
                        @if(auth()->user()->peran === 'HR_ADMIN')
                            <a href="{{ route('master.karyawan.index') }}" class="text-xs font-semibold text-[#0284c7] hover:underline print:hidden">Buka Data Karyawan &rarr;</a>
                        @endif
                    </div>
                    <h4 class="text-base font-bold text-[#3c3c3c]">Menyiapkan Data Perusahaan &amp; Karyawan</h4>
                    <ul class="mt-2.5 list-disc space-y-1.5 pl-4 text-sm leading-relaxed text-[#525252]">
                        <li><strong>Unit Organisasi &amp; Jabatan:</strong> Daftarkan nama bagian/departemen serta daftar jabatan beserta besaran tunjangan jabatannya.</li>
                        <li><strong>Data Karyawan:</strong> Lengkapi nama, NIK Karyawan, Nomor Induk Kependudukan (KTP), status PTKP (tanggungan pajak), gaji pokok, dan nomor rekening bank.</li>
                        <li><strong>Kartu ID QR:</strong> Setiap karyawan otomatis memiliki Kartu ID QR berukuran standar kartu yang siap dicetak dari menu Data Karyawan untuk dipakai saat absen di pos pabrik.</li>
                        <li><strong>Akun Login:</strong> HR dapat membuatkan akun login untuk karyawan yang membutuhkan akses mandiri (tidak wajib bagi operator pabrik yang hanya memakai Kartu ID QR di Kiosk).</li>
                    </ul>
                </div>

                <!-- Tahap 2 -->
                <div class="rounded-[14px] border-2 border-[#e5e5e5] bg-[#f7f7f7] p-5">
                    <div class="mb-2 flex items-center justify-between gap-2">
                        <span class="rounded-[8px] bg-[#1cb0f6] px-2.5 py-1 text-xs font-bold text-[#073047]">Langkah 2 · Penjadwalan</span>
                        @if(auth()->user()->peran === 'HR_ADMIN')
                            <a href="{{ route('master.shift.index') }}" class="text-xs font-semibold text-[#0284c7] hover:underline print:hidden">Buka Shift &amp; Jadwal &rarr;</a>
                        @endif
                    </div>
                    <h4 class="text-base font-bold text-[#3c3c3c]">Mengatur Shift, Libur &amp; Jadwal Kerja</h4>
                    <ul class="mt-2.5 list-disc space-y-1.5 pl-4 text-sm leading-relaxed text-[#525252]">
                        <li><strong>Master Shift:</strong> Tentukan jam masuk, jam pulang, tunjangan shift (jika ada), serta toleransi keterlambatan dan batas waktu scan.</li>
                        <li><strong>Hari Libur Nasional:</strong> Daftarkan tanggal merah atau libur pabrik lebih dulu agar penjadwalan mingguan otomatis melewati hari libur tersebut.</li>
                        <li><strong>Pola Jadwal Mingguan:</strong> HR tidak perlu mengisi jadwal satu per satu—cukup pilih karyawan, rentang tanggal, dan hari kerja untuk membuat jadwal secara massal.</li>
                    </ul>
                </div>

                <!-- Tahap 3 -->
                <div class="rounded-[14px] border-2 border-[#e5e5e5] bg-[#f7f7f7] p-5">
                    <div class="mb-2 flex items-center justify-between gap-2">
                        <span class="rounded-[8px] bg-[#ffc800] px-2.5 py-1 text-xs font-bold text-[#3c3c3c]">Langkah 3 · Harian di Pabrik</span>
                        @if(auth()->user()->peran === 'HR_ADMIN')
                            <a href="{{ route('kiosk.index') }}" class="text-xs font-semibold text-[#0284c7] hover:underline print:hidden">Buka Kiosk QR &rarr;</a>
                        @endif
                    </div>
                    <h4 class="text-base font-bold text-[#3c3c3c]">Pencatatan Kehadiran di Kiosk Pos Pabrik</h4>
                    <ul class="mt-2.5 list-disc space-y-1.5 pl-4 text-sm leading-relaxed text-[#525252]">
                        <li><strong>Pos Terkunci PIN:</strong> Layar Kiosk hanya dibuka menggunakan PIN Pos oleh petugas/HR. Dari layar ini, karyawan tidak bisa membuka menu data HR atau penggajian.</li>
                        <li><strong>Cara Scan:</strong> Karyawan cukup memilih mode <em>Masuk</em> atau <em>Pulang</em> lalu memindai Kartu ID QR lewat kamera, scanner USB, atau memasukkan NIK/ID karyawan secara cepat.</li>
                        <li><strong>Jam Mengikuti Server:</strong> Waktu kehadiran dicatat otomatis sesuai jam pusat agar tidak bisa dimanipulasi dari jam perangkat.</li>
                        <li><strong>Status Otomatis:</strong> Sistem langsung menilai apakah karyawan <em>Hadir</em>, <em>Terlambat</em> (berikut jumlah menitnya), <em>Pulang Cepat</em>, atau melakukan <em>Lembur</em>.</li>
                    </ul>
                </div>

                <!-- Tahap 4 -->
                <div class="rounded-[14px] border-2 border-[#e5e5e5] bg-[#f7f7f7] p-5">
                    <div class="mb-2 flex items-center justify-between gap-2">
                        <span class="rounded-[8px] bg-[#58cc02] px-2.5 py-1 text-xs font-bold text-[#1f3b00]">Langkah 4 · Izin &amp; Cuti</span>
                        @if(auth()->user()->peran === 'HR_ADMIN')
                            <a href="{{ route('cuti.index') }}" class="text-xs font-semibold text-[#0284c7] hover:underline print:hidden">Buka Pengajuan Cuti &rarr;</a>
                        @endif
                    </div>
                    <h4 class="text-base font-bold text-[#3c3c3c]">Pengajuan &amp; Persetujuan Cuti</h4>
                    <ul class="mt-2.5 list-disc space-y-1.5 pl-4 text-sm leading-relaxed text-[#525252]">
                        <li><strong>Sisa Kuota Terjaga:</strong> Pengajuan cuti tahunan selalu memeriksa sisa kuota cuti tahunan masing-masing karyawan.</li>
                        <li><strong>Persetujuan HR:</strong> Saat HR menyetujui cuti, kuota cuti karyawan otomatis berkurang dan jadwal kerja pada tanggal cuti tersebut otomatis berubah status menjadi <em>Cuti</em> (tidak dihitung alpha).</li>
                    </ul>
                </div>
            </div>
        </x-card>

        <!-- Tahap 5: Penjelasan Penggajian & Lembur -->
        <x-card padding="p-6 sm:p-7">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <span class="rounded-[8px] bg-[#1cb0f6] px-2.5 py-1 text-xs font-bold text-[#073047]">Langkah 5 · Akhir Bulan</span>
                    <h3 class="mt-2 text-lg font-bold text-[#3c3c3c]">Bagaimana Sistem Menghitung Gaji, Lembur, Potongan &amp; Pajak</h3>
                </div>
                @if(auth()->user()->peran === 'HR_ADMIN')
                    <a href="{{ route('payroll.index') }}" class="text-xs font-semibold text-[#0284c7] hover:underline print:hidden">Buka Payroll &amp; Slip Gaji &rarr;</a>
                @endif
            </div>

            <div class="mt-4 grid grid-cols-1 gap-4 md:grid-cols-2">
                <div class="rounded-[14px] border-2 border-[#e5e5e5] bg-white p-4">
                    <h4 class="text-sm font-bold text-[#1f3b00]">Komponen Penambah (Pendapatan)</h4>
                    <ul class="mt-2 list-disc space-y-1.5 pl-4 text-sm text-[#525252]">
                        <li><strong>Gaji Pokok &amp; Tunjangan Jabatan:</strong> Diambil langsung dari profil karyawan dan jabatannya pada saat gaji diproses.</li>
                        <li><strong>Tunjangan Shift:</strong> Otomatis dijumlahkan untuk setiap hari karyawan masuk bekerja (hadir atau terlambat) pada shift yang memiliki tunjangan shift.</li>
                        <li><strong>Upah Lembur Otomatis:</strong> Jika karyawan pulang lebih dari <strong>30 menit</strong> melewati jam selesai shift, selisihnya tercatat sebagai lembur. Jam lembur pertama dihitung <strong>1,5×</strong> upah per jam, dan jam berikutnya <strong>2×</strong> upah per jam (dengan dasar upah per jam = gaji pokok ÷ 173).</li>
                    </ul>
                </div>

                <div class="rounded-[14px] border-2 border-[#e5e5e5] bg-white p-4">
                    <h4 class="text-sm font-bold text-[#991b1b]">Komponen Pengurang (Potongan &amp; Pajak)</h4>
                    <ul class="mt-2 list-disc space-y-1.5 pl-4 text-sm text-[#525252]">
                        <li><strong>Potongan Ketidakhadiran &amp; Terlambat:</strong> Dihitung proporsional dari hari tidak masuk tanpa keterangan (alpha) dan akumulasi menit keterlambatan selama periode berjalan.</li>
                        <li><strong>Iuran BPJS &amp; Jaminan Sosial:</strong> Otomatis menghitung potongan JHT (2%), Jaminan Pensiun (1% sesuai batas upah), dan BPJS Kesehatan (1% sesuai batas upah).</li>
                        <li><strong>Pajak PPh 21 Bulanan:</strong> Dihitung otomatis menggunakan tarif efektif bulanan (TER) sesuai status PTKP masing-masing karyawan.</li>
                    </ul>
                </div>
            </div>

            <div class="mt-4 rounded-[12px] border border-[#e5e5e5] bg-[#f7f7f7] p-4 text-sm leading-relaxed text-[#525252]">
                <strong class="text-[#3c3c3c]">Hasil Akhir Penggajian:</strong> Setelah HR menekan proses finalisasi periode gaji, seluruh slip gaji karyawan langsung tersedia untuk dilihat, diunduh sebagai <strong>PDF</strong>, dikirim ke <strong>email karyawan</strong> (satuan maupun sekaligus), serta diekspor ke <strong>daftar transfer bank</strong>.
            </div>
        </x-card>

        <!-- Laporan & Keamanan -->
        <x-card padding="p-6 sm:p-7">
            <h3 class="text-lg font-bold text-[#3c3c3c]">Laporan Pimpinan &amp; Pengawasan Data</h3>
            <div class="mt-3 grid grid-cols-1 gap-4 md:grid-cols-2">
                <div class="space-y-2 text-sm text-[#525252]">
                    <p><strong class="text-[#3c3c3c]">Laporan Tersedia (Siap Ekspor):</strong></p>
                    <ul class="list-disc space-y-1 pl-4">
                        <li><strong>Rekap Gaji Unit:</strong> Melihat total biaya gaji per departemen/unit kerja.</li>
                        <li><strong>Peringkat Disiplin:</strong> Mengetahui karyawan dengan ketepatan waktu dan kehadiran terbaik maupun yang sering terlambat.</li>
                        <li><strong>Persentase Kehadiran:</strong> Ringkasan rasio hadir, terlambat, cuti, dan alpha per unit.</li>
                        <li><strong>Tren Gaji Bersih:</strong> Memantau pergerakan total pengeluaran gaji dari bulan ke bulan.</li>
                    </ul>
                </div>
                <div class="space-y-2 text-sm text-[#525252]">
                    <p><strong class="text-[#3c3c3c]">Pengawasan &amp; Jejak Aktivitas (Audit Log):</strong></p>
                    <p class="leading-relaxed">
                        Setiap perubahan penting—seperti pembukaan akses Kiosk, perubahan data gaji/karyawan, persetujuan cuti, dan finalisasi penggajian—tercatat rapi beserta waktu dan pelaku perubahannya. Ini membantu tim HR dan manajemen memastikan seluruh proses transparan dan dapat dipertanggungjawabkan.
                    </p>
                </div>
            </div>
        </x-card>
    </div>
</x-layouts.app>
