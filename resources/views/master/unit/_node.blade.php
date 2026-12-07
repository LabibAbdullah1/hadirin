@props(['node', 'byParent', 'depth' => 0])
@php
    $badgeVariant = match ($node->tingkat) {
        'DIREKTORAT' => 'green',
        'DIVISI' => 'blue',
        'DEPARTEMEN' => 'yellow',
        default => 'neutral',
    };
@endphp

<div class="rounded-[12px] border-2 border-[#e5e5e5] bg-white p-4" x-data="{ editing: false }">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div class="flex flex-wrap items-center gap-2.5">
            <x-badge :variant="$badgeVariant">{{ $node->tingkat }}</x-badge>
            <span class="font-mono text-xs font-semibold text-[#525252]">{{ $node->kode_unit }}</span>
            <span class="text-sm font-bold text-[#3c3c3c]">{{ $node->nama_unit }}</span>
            @if (! $node->status_aktif)
                <x-badge variant="red">Nonaktif</x-badge>
            @endif
            <span class="text-xs text-[#777777] tabular-nums">({{ $node->karyawan_count }} karyawan)</span>
        </div>

        <div class="flex items-center gap-2">
            <button type="button" @click="editing = !editing" class="inline-flex min-h-[44px] sm:min-h-[36px] items-center rounded-[8px] border border-[#e5e5e5] px-3 sm:px-2.5 py-1 text-xs font-semibold text-[#0369a1] hover:border-[#1cb0f6]">
                Edit
            </button>
            <form method="POST" action="{{ route('master.unit.destroy', $node) }}"
                  @submit.prevent="$dispatch('open-confirm', {
                      form: $el,
                      title: 'Hapus unit organisasi',
                      message: {{ Js::from("Unit {$node->nama_unit} akan dihapus jika belum memiliki sub-unit atau karyawan.") }},
                      confirmText: 'Ya, hapus unit'
                  })">
                @csrf
                @method('DELETE')
                <button type="submit" class="inline-flex min-h-[44px] sm:min-h-[36px] items-center gap-1.5 rounded-[8px] border border-[#e5e5e5] px-3 sm:px-2.5 py-1 text-xs font-semibold text-[#525252] hover:border-[#ff4b4b] hover:text-[#b91c1c]">
                    <x-icon name="trash" class="h-3.5 w-3.5" />
                    <span>Hapus</span>
                </button>
            </form>
        </div>
    </div>

    <form method="POST" action="{{ route('master.unit.update', $node) }}" x-show="editing" x-transition.opacity style="display: none;"
          class="mt-3 flex flex-col gap-2 rounded-[10px] border border-[#e5e5e5] bg-[#f7f7f7] p-3 sm:flex-row sm:items-center">
        @csrf
        @method('PUT')
        <input name="nama_unit" type="text" value="{{ $node->nama_unit }}" required maxlength="100"
               class="min-h-[40px] flex-1 rounded-[8px] border-2 border-[#e5e5e5] bg-white px-3 text-sm">
        <x-select name="status_aktif"
                  width="w-full sm:w-32"
                  :selected="$node->status_aktif ? '1' : '0'"
                  :options="['1' => 'Aktif', '0' => 'Nonaktif']" />
        <div class="flex gap-1.5">
            <button type="submit" class="min-h-[40px] rounded-[8px] border-b-2 border-[#46a302] bg-[#58cc02] px-3 text-xs font-semibold text-[#1f3b00]">Simpan</button>
            <button type="button" @click="editing = false" class="min-h-[40px] rounded-[8px] border border-[#e5e5e5] bg-white px-3 text-xs font-semibold text-[#525252]">Batal</button>
        </div>
    </form>

    @if ($byParent->has($node->unit_id))
        <div class="mt-3 space-y-3 border-l-2 border-[#e5e5e5] pl-4">
            @foreach ($byParent[$node->unit_id] as $child)
                @include('master.unit._node', ['node' => $child, 'byParent' => $byParent, 'depth' => $depth + 1])
            @endforeach
        </div>
    @endif
</div>
