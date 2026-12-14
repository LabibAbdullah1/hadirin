<x-layouts.app title="Data Karyawan">
    @php
        $filterUnitOpts = ['' => 'Semua unit'] + $units->mapWithKeys(fn ($u) => [$u->unit_id => $u->nama_unit])->all();
        $unitOpts = $units->mapWithKeys(fn ($u) => [$u->unit_id => $u->nama_unit])->all();
        $jabatanCreateOpts = $jabatans->mapWithKeys(fn ($j) => [
            $j->jabatan_id => $j->nama_jabatan . ' (' . number_format((float) $j->gaji_min / 1000000, 1) . '–' . number_format((float) $j->gaji_max / 1000000, 1) . ' jt)',
        ])->all();
        $jabatanEditOpts = $jabatans->mapWithKeys(fn ($j) => [$j->jabatan_id => $j->nama_jabatan])->all();
        $jabatanMeta = $jabatans->map(fn ($j) => [
            'id' => (int) $j->jabatan_id,
            'unit_id' => $j->unit_id ? (int) $j->unit_id : null,
            'nama' => $j->nama_jabatan,
            'gaji_min' => (int) $j->gaji_min,
            'gaji_max' => (int) $j->gaji_max,
        ])->values()->all();
        $ptkpCreateOpts = $ptkps->mapWithKeys(fn ($p) => [$p->kode_ptkp => "{$p->kode_ptkp} - {$p->deskripsi}"])->all();
        $ptkpEditOpts = $ptkps->mapWithKeys(fn ($p) => [$p->kode_ptkp => $p->kode_ptkp])->all();
        $statusFilterOpts = ['' => 'Semua status', 'AKTIF' => 'AKTIF', 'CUTI_PANJANG' => 'CUTI_PANJANG', 'NONAKTIF' => 'NONAKTIF'];
        $statusEditOpts = ['AKTIF' => 'AKTIF', 'CUTI_PANJANG' => 'CUTI_PANJANG', 'NONAKTIF' => 'NONAKTIF'];
        $peranOpts = ['KARYAWAN' => 'KARYAWAN', 'MANAJER_UNIT' => 'MANAJER_UNIT', 'HR_ADMIN' => 'HR_ADMIN'];
        $defaultUnitId = (int) old('unit_id', $units->first()?->unit_id);
        $defaultJabatan = $jabatans->firstWhere('jabatan_id', old('jabatan_id')) ?? $jabatans->first();
    @endphp
    <div class="space-y-6" x-data="{
        showCreate: {{ old('nik_karyawan') ? 'true' : 'false' }},
        buatAkun: {{ old('buat_akun', true) ? 'true' : 'false' }},
        jabatanList: {{ Js::from($jabatanMeta) }},
        createUnitId: {{ $defaultUnitId }},
        createJabatanId: {{ (int) ($defaultJabatan?->jabatan_id ?? 0) }},
        createGaji: {{ (int) old('gaji_pokok', $defaultJabatan?->gaji_min ?? 5000000) }},
        editModal: false,
        editUrl: '',
        form: {
            nama_lengkap: '',
            no_hp: '',
            no_rekening: '',
            unit_id: '',
            jabatan_id: '',
            kode_ptkp: '',
            tanggal_masuk: '',
            status_karyawan: 'AKTIF',
            gaji_pokok: ''
        },
        akunModal: false,
        akunUrl: '',
        akunNama: '',
        jabatansForUnit(unitId) {
            const uid = Number(unitId);
            const matched = this.jabatanList.filter(j => j.unit_id === uid || j.unit_id === null);
            return matched.length > 0 ? matched : this.jabatanList;
        },
        jabatanInfo(jabId) {
            return this.jabatanList.find(j => j.id === Number(jabId)) || null;
        },
        formatRp(n) {
            return 'Rp ' + Number(n || 0).toLocaleString('id-ID');
        },
        onCreateUnitChange() {
            const opts = this.jabatansForUnit(this.createUnitId);
            if (opts.length && !opts.some(j => j.id === Number(this.createJabatanId))) {
                this.createJabatanId = opts[0].id;
            }
            this.onCreateJabatanChange();
        },
        onCreateJabatanChange() {
            const info = this.jabatanInfo(this.createJabatanId);
            if (!info) return;
            const g = Number(this.createGaji || 0);
            if (g < info.gaji_min || g > info.gaji_max) {
                this.createGaji = info.gaji_min;
            }
        },
        onEditUnitChange() {
            const opts = this.jabatansForUnit(this.form.unit_id);
            if (opts.length && !opts.some(j => j.id === Number(this.form.jabatan_id))) {
                this.form.jabatan_id = opts[0].id;
            }
            this.onEditJabatanChange();
        },
        onEditJabatanChange() {
            const info = this.jabatanInfo(this.form.jabatan_id);
            if (!info) return;
            const g = Number(this.form.gaji_pokok || 0);
            if (g < info.gaji_min || g > info.gaji_max) {
                this.form.gaji_pokok = info.gaji_min;
            }
        },
        openEdit(url, data) {
            this.editUrl = url;
            this.form = { ...data };
            this.editModal = true;
        },
        openAkun(url, nama) {
            this.akunUrl = url;
            this.akunNama = nama;
            this.akunModal = true;
        }
    }">

        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <form method="GET" class="flex flex-1 flex-wrap items-center gap-2">
                <input name="q" type="search" value="{{ $search }}" placeholder="Cari nama atau NIK"
                       class="min-h-[44px] w-full rounded-[10px] border-2 border-[#e5e5e5] bg-white px-3.5 text-sm sm:w-64">
                <x-select name="unit_id" width="w-full sm:w-52" :selected="$unitId ?? ''" :options="$filterUnitOpts" />
                <x-select name="status" width="w-full sm:w-44" :selected="$status ?? ''" :options="$statusFilterOpts" />
                <x-button type="submit" variant="secondary">Filter</x-button>
            </form>

            <x-button type="button" variant="primary" @click="showCreate = !showCreate">
                <x-icon name="plus" class="h-4 w-4" />
                <span>Tambah karyawan</span>
            </x-button>
        </div>

        <div x-show="showCreate" x-transition.opacity style="display: none;">
            <x-card>
                <h2 class="mb-4 text-base font-bold text-[#3c3c3c]">Registrasi karyawan baru</h2>
                <form method="POST" action="{{ route('master.karyawan.store') }}" class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    @csrf
                    <div>
                        <label class="mb-1 block text-xs font-semibold">NIK karyawan (otomatis)</label>
                        <input name="nik_karyawan" type="text" value="{{ old('nik_karyawan', $nextNik) }}" class="min-h-[44px] w-full rounded-[10px] border-2 border-[#e5e5e5] px-3 text-sm font-mono" placeholder="{{ $nextNik }}">
                        <p class="mt-0.5 text-[11px] text-[#777777]">Nomor urut berikutnya otomatis; kosongkan untuk auto-generate.</p>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold">No. KTP (16 digit)</label>
                        <input name="no_ktp" type="text" value="{{ old('no_ktp') }}" required maxlength="16" minlength="16" class="min-h-[44px] w-full rounded-[10px] border-2 border-[#e5e5e5] px-3 text-sm font-mono">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold">NPWP (opsional)</label>
                        <input name="npwp" type="text" value="{{ old('npwp') }}" maxlength="20" class="min-h-[44px] w-full rounded-[10px] border-2 border-[#e5e5e5] px-3 text-sm font-mono" placeholder="09.000.000.1-216.000">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold">Nama lengkap</label>
                        <input name="nama_lengkap" type="text" value="{{ old('nama_lengkap') }}" required class="min-h-[44px] w-full rounded-[10px] border-2 border-[#e5e5e5] px-3 text-sm">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold">Jenis kelamin</label>
                        <x-select name="jenis_kelamin" :selected="old('jenis_kelamin', 'L')" :options="['L' => 'Laki-laki', 'P' => 'Perempuan']" />
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold">Email kantor</label>
                        <input name="email_kantor" type="email" value="{{ old('email_kantor') }}" required class="min-h-[44px] w-full rounded-[10px] border-2 border-[#e5e5e5] px-3 text-sm">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold">No. HP</label>
                        <input name="no_hp" type="text" value="{{ old('no_hp') }}" required class="min-h-[44px] w-full rounded-[10px] border-2 border-[#e5e5e5] px-3 text-sm font-mono">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold">No. rekening</label>
                        <input name="no_rekening" type="text" value="{{ old('no_rekening') }}" required class="min-h-[44px] w-full rounded-[10px] border-2 border-[#e5e5e5] px-3 text-sm font-mono">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold">Tanggal masuk</label>
                        <input name="tanggal_masuk" type="date" value="{{ old('tanggal_masuk', date('Y-m-d')) }}" required class="min-h-[44px] w-full rounded-[10px] border-2 border-[#e5e5e5] px-3 text-sm">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold">Unit organisasi</label>
                        <x-select name="unit_id" alpineModel="createUnitId" onChange="onCreateUnitChange()" :options="$unitOpts" />
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold">Jabatan (sinkron unit)</label>
                        <x-select name="jabatan_id"
                                  alpineModel="createJabatanId"
                                  alpineOptions="jabatansForUnit(createUnitId).map(j => ({ value: String(j.id), label: j.nama + ' (' + formatRp(j.gaji_min) + '–' + formatRp(j.gaji_max) + ')' }))"
                                  onChange="onCreateJabatanChange()"
                                  :searchable="true" />
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold">Status PTKP</label>
                        <x-select name="kode_ptkp" :selected="old('kode_ptkp', 'TK/0')" :options="$ptkpCreateOpts" />
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold">Gaji pokok (Rp)</label>
                        <input name="gaji_pokok" type="number" x-model.number="createGaji"
                               :min="jabatanInfo(createJabatanId)?.gaji_min || 1"
                               :max="jabatanInfo(createJabatanId)?.gaji_max || ''"
                               required class="min-h-[44px] w-full rounded-[10px] border-2 border-[#e5e5e5] px-3 text-sm font-mono tabular-nums">
                        <p class="mt-0.5 text-[11px] text-[#0369a1]" x-show="jabatanInfo(createJabatanId)" x-text="'Rentang jabatan: ' + formatRp(jabatanInfo(createJabatanId)?.gaji_min) + ' – ' + formatRp(jabatanInfo(createJabatanId)?.gaji_max)"></p>
                    </div>

                    <div class="sm:col-span-2 lg:col-span-4 rounded-[12px] border-2 border-[#e5e5e5] bg-[#f7f7f7] p-4">
                        <label class="flex cursor-pointer items-center gap-2.5 text-sm font-semibold text-[#3c3c3c]">
                            <input type="checkbox" name="buat_akun" value="1" x-model="buatAkun" class="h-4 w-4 rounded border-2 border-[#e5e5e5]">
                            <span>Buat akun login agar karyawan bisa langsung absensi & ajukan cuti</span>
                        </label>

                        <div x-show="buatAkun" class="mt-3 grid grid-cols-1 gap-3 sm:grid-cols-3">
                            <div>
                                <label class="mb-1 block text-xs font-semibold">Username login</label>
                                <input name="username" type="text" value="{{ old('username') }}" :required="buatAkun"
                                       class="min-h-[44px] w-full rounded-[10px] border-2 border-[#e5e5e5] bg-white px-3 text-sm font-mono" placeholder="operator_41">
                            </div>
                            <div>
                                <label class="mb-1 block text-xs font-semibold">Kata sandi awal (min 8 karakter, huruf &amp; angka)</label>
                                <input name="password" type="password" :required="buatAkun" minlength="8"
                                       class="min-h-[44px] w-full rounded-[10px] border-2 border-[#e5e5e5] bg-white px-3 text-sm" placeholder="Minimal 8 karakter">
                            </div>
                            <div>
                                <label class="mb-1 block text-xs font-semibold">Peran sistem</label>
                                <x-select name="peran" :selected="old('peran', 'KARYAWAN')" :options="$peranOpts" />
                            </div>
                        </div>
                    </div>

                    <div class="sm:col-span-2 lg:col-span-4 flex justify-end">
                        <x-button type="submit" variant="primary">Simpan karyawan</x-button>
                    </div>
                </form>
            </x-card>
        </div>

        <x-card padding="p-4 sm:p-5">
            <!-- Reflow Kartu Mobile -->
            <div class="space-y-3 md:hidden">
                @foreach ($karyawans as $k)
                    <div class="rounded-[12px] border-2 border-[#e5e5e5] bg-[#f7f7f7] p-4 space-y-3">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <p class="font-mono text-xs font-semibold text-[#525252] tabular-nums">{{ $k->nik_karyawan }}</p>
                                <a href="{{ route('master.karyawan.show', $k) }}" class="block truncate text-sm font-bold text-[#0369a1] hover:underline">{{ $k->nama_lengkap }}</a>
                                <p class="truncate text-xs text-[#777777]">{{ $k->unit->nama_unit }} · {{ $k->jabatan->nama_jabatan }}</p>
                            </div>
                            <x-badge :variant="$k->status_karyawan === 'AKTIF' ? 'green' : ($k->status_karyawan === 'CUTI_PANJANG' ? 'yellow' : 'red')">
                                {{ $k->status_karyawan }}
                            </x-badge>
                        </div>

                        <div class="flex items-center justify-between rounded-[8px] border border-[#e5e5e5] bg-white px-3 py-2 text-xs">
                            @php
                                $akhirKerja = $k->tanggal_keluar ?? now();
                                $diffKerja = $k->tanggal_masuk->diff($akhirKerja);
                                $masaKerja = trim(($diffKerja->y > 0 ? $diffKerja->y . ' thn ' : '') . ($diffKerja->m > 0 ? $diffKerja->m . ' bln' : ($diffKerja->y === 0 ? $diffKerja->d . ' hr' : '')));
                            @endphp
                            <span class="text-[#777777]">Masuk {{ $k->tanggal_masuk->format('d/m/Y') }} ({{ $masaKerja }})</span>
                            <span class="font-mono font-bold text-[#3c3c3c] tabular-nums">Rp {{ number_format((float) $k->gaji_pokok, 0, ',', '.') }}</span>
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            @if ($k->akun)
                                <span class="font-mono text-xs font-semibold text-[#3c3c3c]">Akun: {{ $k->akun->username }}</span>
                                <x-badge :variant="$k->akun->is_active ? 'blue' : 'red'">
                                    {{ $k->akun->is_active ? $k->akun->peran : 'Nonaktif' }}
                                </x-badge>
                                <form method="POST" action="{{ route('master.karyawan.akun.destroy', $k) }}"
                                      @submit.prevent="$dispatch('open-confirm', {
                                          form: $el,
                                          title: 'Hapus akun login',
                                          message: {{ Js::from("Akun login {$k->akun->username} milik {$k->nama_lengkap} akan dihapus.") }},
                                          confirmText: 'Ya, hapus akun'
                                      })">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="inline-flex min-h-[44px] items-center rounded-[10px] border border-[#ff4b4b]/40 bg-[#fef2f2] px-3 text-xs font-semibold text-[#b91c1c]">Hapus akun</button>
                                </form>
                            @else
                                <button type="button"
                                        @click="openAkun({{ Js::from(route('master.karyawan.akun.store', $k)) }}, {{ Js::from($k->nama_lengkap) }})"
                                        class="inline-flex min-h-[44px] items-center rounded-[10px] border border-[#1cb0f6] bg-[#1cb0f6]/10 px-3 text-xs font-semibold text-[#0369a1]">
                                    Buat akun
                                </button>
                            @endif
                        </div>

                        <div class="grid grid-cols-3 gap-2 pt-1">
                            <button type="button"
                                    @click="openEdit({{ Js::from(route('master.karyawan.update', $k)) }}, {{ Js::from([
                                        'nama_lengkap' => $k->nama_lengkap,
                                        'no_hp' => $k->no_hp,
                                        'no_rekening' => $k->no_rekening,
                                        'unit_id' => $k->unit_id,
                                        'jabatan_id' => $k->jabatan_id,
                                        'kode_ptkp' => $k->kode_ptkp,
                                        'tanggal_masuk' => $k->tanggal_masuk->format('Y-m-d'),
                                        'status_karyawan' => $k->status_karyawan,
                                        'gaji_pokok' => (int) $k->gaji_pokok,
                                    ]) }})"
                                    class="inline-flex min-h-[44px] items-center justify-center rounded-[10px] border-2 border-[#e5e5e5] bg-white px-2 text-xs font-semibold text-[#0369a1]">
                                Edit
                            </button>
                            <form method="POST" action="{{ route('master.karyawan.toggle-status', $k) }}">
                                @csrf
                                @method('PATCH')
                                <button type="submit"
                                        class="inline-flex min-h-[44px] w-full items-center justify-center rounded-[10px] border-2 px-2 text-xs font-semibold {{ $k->status_karyawan === 'NONAKTIF' ? 'border-[#46a302] bg-[#58cc02]/15 text-[#245200]' : 'border-[#d9a300] bg-[#ffc800]/20 text-[#5c4300]' }}">
                                    {{ $k->status_karyawan === 'NONAKTIF' ? 'Aktifkan' : 'Nonaktif' }}
                                </button>
                            </form>
                            <form method="POST" action="{{ route('master.karyawan.destroy', $k) }}"
                                  @submit.prevent="$dispatch('open-confirm', {
                                      form: $el,
                                      title: 'Hapus data karyawan',
                                      message: {{ Js::from("Data {$k->nama_lengkap} ({$k->nik_karyawan}) akan dihapus permanen jika belum memiliki riwayat transaksi.") }},
                                      confirmText: 'Ya, hapus karyawan'
                                  })">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="inline-flex min-h-[44px] w-full items-center justify-center rounded-[10px] border-2 border-[#e5e5e5] bg-white px-2 text-xs font-semibold text-[#b91c1c]">
                                    Hapus
                                </button>
                            </form>
                        </div>
                    </div>
                @endforeach
            </div>

            <!-- Tabel Desktop -->
            <div class="hidden overflow-x-auto md:block">
                <table class="w-full min-w-[960px] text-left text-sm">
                    <thead>
                        <tr class="border-b-2 border-[#e5e5e5] text-xs font-semibold text-[#525252]">
                            <th class="pb-3 pr-4 whitespace-nowrap">NIK</th>
                            <th class="pb-3 pr-4">Nama lengkap</th>
                            <th class="pb-3 pr-4">Unit & Jabatan</th>
                            <th class="pb-3 pr-4 whitespace-nowrap">Bergabung & Masa kerja</th>
                            <th class="pb-3 pr-4">Akun login</th>
                            <th class="pb-3 pr-4 text-right whitespace-nowrap">Gaji pokok</th>
                            <th class="pb-3 px-3 text-center whitespace-nowrap">Status</th>
                            <th class="pb-3 pl-3 text-right whitespace-nowrap w-1">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#e5e5e5]">
                        @foreach ($karyawans as $k)
                            <tr>
                                <td class="py-3 pr-4 font-mono text-xs font-semibold tabular-nums whitespace-nowrap">{{ $k->nik_karyawan }}</td>
                                <td class="py-3 pr-4">
                                    <a href="{{ route('master.karyawan.show', $k) }}" class="font-semibold text-[#0369a1] hover:underline">{{ $k->nama_lengkap }}</a>
                                    <p class="text-xs text-[#777777]">{{ $k->email_kantor }} · {{ $k->kode_ptkp }}</p>
                                </td>
                                <td class="py-3 pr-4">
                                    <p class="text-xs font-semibold text-[#3c3c3c]">{{ $k->unit->nama_unit }}</p>
                                    <p class="text-xs text-[#777777]">{{ $k->jabatan->nama_jabatan }}</p>
                                </td>
                                <td class="py-3 pr-4 whitespace-nowrap">
                                    @php
                                        $akhirKerja = $k->tanggal_keluar ?? now();
                                        $diffKerja = $k->tanggal_masuk->diff($akhirKerja);
                                        $masaKerja = trim(($diffKerja->y > 0 ? $diffKerja->y . ' thn ' : '') . ($diffKerja->m > 0 ? $diffKerja->m . ' bln' : ($diffKerja->y === 0 ? $diffKerja->d . ' hr' : '')));
                                    @endphp
                                    <p class="font-mono text-xs font-semibold text-[#3c3c3c] tabular-nums">{{ $k->tanggal_masuk->format('d M Y') }}</p>
                                    <p class="text-xs text-[#777777]">{{ $masaKerja }}</p>
                                </td>
                                <td class="py-3 pr-4">
                                    @if ($k->akun)
                                        <div class="flex flex-wrap items-center gap-1.5">
                                            <span class="font-mono text-xs font-semibold text-[#3c3c3c]">{{ $k->akun->username }}</span>
                                            <x-badge :variant="$k->akun->is_active ? 'blue' : 'red'">
                                                {{ $k->akun->is_active ? $k->akun->peran : 'Nonaktif' }}
                                            </x-badge>
                                            <form method="POST" action="{{ route('master.karyawan.akun.destroy', $k) }}"
                                                  @submit.prevent="$dispatch('open-confirm', {
                                                      form: $el,
                                                      title: 'Hapus akun login',
                                                      message: {{ Js::from("Akun login {$k->akun->username} milik {$k->nama_lengkap} akan dihapus.") }},
                                                      confirmText: 'Ya, hapus akun'
                                                  })">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="inline-flex min-h-[28px] items-center rounded-[6px] border border-[#ff4b4b]/40 bg-[#fef2f2] px-2 text-[11px] font-semibold text-[#b91c1c] hover:border-[#ff4b4b]">Hapus akun</button>
                                            </form>
                                        </div>
                                    @else
                                        <button type="button"
                                                @click="openAkun({{ Js::from(route('master.karyawan.akun.store', $k)) }}, {{ Js::from($k->nama_lengkap) }})"
                                                class="inline-flex min-h-[32px] items-center rounded-[8px] border border-[#1cb0f6] bg-[#1cb0f6]/10 px-2.5 text-xs font-semibold text-[#0369a1] hover:bg-[#1cb0f6]/20 whitespace-nowrap">
                                            Buat akun
                                        </button>
                                    @endif
                                </td>
                                <td class="py-3 pr-4 text-right font-mono font-semibold tabular-nums whitespace-nowrap">Rp {{ number_format((float) $k->gaji_pokok, 0, ',', '.') }}</td>
                                <td class="py-3 px-3 text-center whitespace-nowrap">
                                    <x-badge :variant="$k->status_karyawan === 'AKTIF' ? 'green' : ($k->status_karyawan === 'CUTI_PANJANG' ? 'yellow' : 'red')">
                                        {{ $k->status_karyawan }}
                                    </x-badge>
                                </td>
                                <td class="py-3 pl-3 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center justify-end gap-1.5">
                                        <a href="{{ route('master.karyawan.show', $k) }}"
                                           class="inline-flex min-h-[36px] items-center rounded-[8px] border border-[#e5e5e5] bg-[#f7f7f7] px-2.5 text-xs font-semibold text-[#3c3c3c] hover:border-[#58cc02]">
                                            Profil
                                        </a>
                                        <button type="button"
                                                @click="openEdit({{ Js::from(route('master.karyawan.update', $k)) }}, {{ Js::from([
                                                    'nama_lengkap' => $k->nama_lengkap,
                                                    'no_hp' => $k->no_hp,
                                                    'no_rekening' => $k->no_rekening,
                                                    'unit_id' => $k->unit_id,
                                                    'jabatan_id' => $k->jabatan_id,
                                                    'kode_ptkp' => $k->kode_ptkp,
                                                    'tanggal_masuk' => $k->tanggal_masuk->format('Y-m-d'),
                                                    'status_karyawan' => $k->status_karyawan,
                                                    'gaji_pokok' => (int) $k->gaji_pokok,
                                                ]) }})"
                                                class="inline-flex min-h-[36px] items-center rounded-[8px] border border-[#e5e5e5] px-2.5 text-xs font-semibold text-[#0369a1] hover:border-[#1cb0f6]">
                                            Edit
                                        </button>
                                        <form method="POST" action="{{ route('master.karyawan.toggle-status', $k) }}">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit"
                                                    class="inline-flex min-h-[36px] items-center rounded-[8px] border px-2.5 text-xs font-semibold {{ $k->status_karyawan === 'NONAKTIF' ? 'border-[#46a302] bg-[#58cc02]/15 text-[#245200]' : 'border-[#d9a300] bg-[#ffc800]/20 text-[#5c4300]' }}">
                                                {{ $k->status_karyawan === 'NONAKTIF' ? 'Aktifkan' : 'Nonaktifkan' }}
                                            </button>
                                        </form>
                                        <form method="POST" action="{{ route('master.karyawan.destroy', $k) }}"
                                              @submit.prevent="$dispatch('open-confirm', {
                                                  form: $el,
                                                  title: 'Hapus data karyawan',
                                                  message: {{ Js::from("Data {$k->nama_lengkap} ({$k->nik_karyawan}) akan dihapus permanen jika belum memiliki riwayat transaksi.") }},
                                                  confirmText: 'Ya, hapus karyawan'
                                              })">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="inline-flex min-h-[36px] items-center rounded-[8px] border border-[#e5e5e5] px-2.5 text-xs font-semibold text-[#525252] hover:border-[#ff4b4b] hover:text-[#b91c1c]">
                                                Hapus
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="mt-4">
                {{ $karyawans->links() }}
            </div>
        </x-card>

        <!-- Modal Buat Akun Karyawan -->
        <div x-show="akunModal" x-transition.opacity class="fixed inset-0 z-50 flex items-end justify-center p-0 sm:items-center sm:p-4" style="display: none;">
            <div class="fixed inset-0 bg-[#3c3c3c]/40" @click="akunModal = false"></div>
            <div class="relative z-10 max-h-[90dvh] w-full max-w-md overflow-y-auto rounded-t-[18px] border-2 border-[#e5e5e5] bg-white p-4 pb-[calc(1.25rem+env(safe-area-inset-bottom))] sm:rounded-[14px] sm:p-6">
                <div class="mb-4 flex items-center justify-between">
                    <div>
                        <h3 class="text-base font-bold text-[#3c3c3c]">Buat akun login</h3>
                        <p class="text-xs text-[#777777]" x-text="akunNama"></p>
                    </div>
                    <button type="button" @click="akunModal = false" class="flex min-h-[44px] min-w-[44px] items-center justify-center rounded-[10px] text-[#525252] hover:bg-[#f7f7f7]" aria-label="Tutup modal">
                        <x-icon name="x" class="h-4 w-4" />
                    </button>
                </div>

                <form method="POST" :action="akunUrl" class="space-y-3.5">
                    @csrf
                    <div>
                        <label class="mb-1 block text-xs font-semibold">Username</label>
                        <input name="username" type="text" required class="min-h-[44px] w-full rounded-[10px] border-2 border-[#e5e5e5] px-3 text-sm font-mono" placeholder="operator_baru">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold">Kata sandi (min 8 karakter, huruf &amp; angka)</label>
                        <input name="password" type="password" required minlength="8" class="min-h-[44px] w-full rounded-[10px] border-2 border-[#e5e5e5] px-3 text-sm">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold">Peran sistem</label>
                        <x-select name="peran" selected="KARYAWAN" :options="$peranOpts" />
                    </div>
                    <div class="mt-2 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                        <x-button type="button" variant="secondary" class="w-full sm:w-auto" @click="akunModal = false">Batal</x-button>
                        <x-button type="submit" variant="primary" class="w-full sm:w-auto">Buat akun</x-button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal Edit Karyawan -->
        <div x-show="editModal" x-transition.opacity class="fixed inset-0 z-50 flex items-end justify-center p-0 sm:items-center sm:p-4" style="display: none;">
            <div class="fixed inset-0 bg-[#3c3c3c]/40" @click="editModal = false"></div>
            <div class="relative z-10 max-h-[90dvh] w-full max-w-xl overflow-y-auto rounded-t-[18px] border-2 border-[#e5e5e5] bg-white p-4 pb-[calc(1.25rem+env(safe-area-inset-bottom))] sm:rounded-[14px] sm:p-6">
                <div class="mb-4 flex items-center justify-between">
                    <h3 class="text-base font-bold text-[#3c3c3c]">Ubah data karyawan</h3>
                    <button type="button" @click="editModal = false" class="flex min-h-[44px] min-w-[44px] items-center justify-center rounded-[10px] text-[#525252] hover:bg-[#f7f7f7]" aria-label="Tutup modal">
                        <x-icon name="x" class="h-4 w-4" />
                    </button>
                </div>

                <form method="POST" :action="editUrl" class="grid grid-cols-1 gap-3.5 sm:grid-cols-2">
                    @csrf
                    @method('PUT')
                    <div class="sm:col-span-2">
                        <label class="mb-1 block text-xs font-semibold">Nama lengkap</label>
                        <input name="nama_lengkap" type="text" x-model="form.nama_lengkap" required class="min-h-[44px] w-full rounded-[10px] border-2 border-[#e5e5e5] px-3 text-sm">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold">No. HP</label>
                        <input name="no_hp" type="text" x-model="form.no_hp" required class="min-h-[44px] w-full rounded-[10px] border-2 border-[#e5e5e5] px-3 text-sm font-mono">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold">No. rekening</label>
                        <input name="no_rekening" type="text" x-model="form.no_rekening" required class="min-h-[44px] w-full rounded-[10px] border-2 border-[#e5e5e5] px-3 text-sm font-mono">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold">Unit organisasi</label>
                        <x-select name="unit_id" alpineModel="form.unit_id" onChange="onEditUnitChange()" :options="$unitOpts" />
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold">Jabatan (sinkron unit)</label>
                        <x-select name="jabatan_id"
                                  alpineModel="form.jabatan_id"
                                  alpineOptions="jabatansForUnit(form.unit_id).map(j => ({ value: String(j.id), label: j.nama + ' (' + formatRp(j.gaji_min) + '–' + formatRp(j.gaji_max) + ')' }))"
                                  onChange="onEditJabatanChange()"
                                  :searchable="true" />
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold">Status PTKP</label>
                        <x-select name="kode_ptkp" alpineModel="form.kode_ptkp" :options="$ptkpEditOpts" />
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold">Status karyawan</label>
                        <x-select name="status_karyawan" alpineModel="form.status_karyawan" :options="$statusEditOpts" />
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold">Tanggal masuk</label>
                        <input name="tanggal_masuk" type="date" x-model="form.tanggal_masuk" required class="min-h-[44px] w-full rounded-[10px] border-2 border-[#e5e5e5] px-3 text-sm">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold">Gaji pokok (Rp)</label>
                        <input name="gaji_pokok" type="number" x-model.number="form.gaji_pokok"
                               :min="jabatanInfo(form.jabatan_id)?.gaji_min || 1"
                               :max="jabatanInfo(form.jabatan_id)?.gaji_max || ''"
                               required class="min-h-[44px] w-full rounded-[10px] border-2 border-[#e5e5e5] px-3 text-sm font-mono tabular-nums">
                        <p class="mt-0.5 text-[11px] text-[#0369a1]" x-show="jabatanInfo(form.jabatan_id)" x-text="'Rentang jabatan: ' + formatRp(jabatanInfo(form.jabatan_id)?.gaji_min) + ' – ' + formatRp(jabatanInfo(form.jabatan_id)?.gaji_max)"></p>
                    </div>
                    <div class="sm:col-span-2 mt-2 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                        <x-button type="button" variant="secondary" class="w-full sm:w-auto" @click="editModal = false">Batal</x-button>
                        <x-button type="submit" variant="primary" class="w-full sm:w-auto">Simpan perubahan</x-button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-layouts.app>
