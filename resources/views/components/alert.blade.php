@if (session('success'))
    <div x-data="{ show: true }" x-show="show" x-transition.opacity class="mb-5 flex items-start justify-between gap-3 rounded-[12px] border-2 border-[#58cc02] bg-[#58cc02]/15 px-4 py-3 text-sm font-medium text-[#245200]" role="status">
        <div class="flex items-start gap-2.5">
            <x-icon name="check" class="mt-0.5 h-[18px] w-[18px] shrink-0 text-[#46a302]" />
            <span>{{ session('success') }}</span>
        </div>
        <button type="button" @click="show = false" class="min-h-[32px] min-w-[32px] rounded-[8px] p-1 text-[#245200] hover:bg-[#58cc02]/20" aria-label="Tutup notifikasi">
            <x-icon name="x" class="h-4 w-4" />
        </button>
    </div>
@endif

@if (session('error'))
    <div x-data="{ show: true }" x-show="show" x-transition.opacity class="mb-5 flex items-start justify-between gap-3 rounded-[12px] border-2 border-[#ff4b4b] bg-[#fef2f2] px-4 py-3 text-sm font-medium text-[#991b1b]" role="alert">
        <div class="flex items-start gap-2.5">
            <x-icon name="alert" class="mt-0.5 h-[18px] w-[18px] shrink-0 text-[#dc2626]" />
            <span>{{ session('error') }}</span>
        </div>
        <button type="button" @click="show = false" class="min-h-[32px] min-w-[32px] rounded-[8px] p-1 text-[#991b1b] hover:bg-[#ff4b4b]/15" aria-label="Tutup peringatan">
            <x-icon name="x" class="h-4 w-4" />
        </button>
    </div>
@endif

@if ($errors->any())
    <div class="mb-5 rounded-[12px] border-2 border-[#ffc800] bg-[#ffc800]/15 px-4 py-3 text-sm text-[#4a3600]" role="alert">
        <p class="font-semibold">Periksa kembali isian formulir:</p>
        <ul class="mt-1 list-disc pl-5">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif
