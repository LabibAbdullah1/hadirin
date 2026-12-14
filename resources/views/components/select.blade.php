@props([
    'name' => '',
    'options' => [],
    'selected' => '',
    'placeholder' => 'Pilih opsi',
    'autoSubmit' => false,
    'alpineModel' => null,
    'alpineOptions' => null,
    'onChange' => null,
    'searchable' => null,
    'width' => 'w-full',
])

@php
    $normalized = [];
    foreach ($options as $key => $val) {
        if (is_array($val) && array_key_exists('value', $val) && array_key_exists('label', $val)) {
            $normalized[] = ['value' => (string) $val['value'], 'label' => (string) $val['label']];
        } else {
            $normalized[] = ['value' => (string) $key, 'label' => (string) $val];
        }
    }
    $initialValue = (string) ($selected ?? '');
    $isSearchable = $searchable ?? (count($normalized) > 8 || $alpineOptions !== null);
@endphp

<div {{ $attributes->merge(['class' => "relative {$width}"]) }}
     x-data="{
         open: false,
         search: '',
         showTriggerTip: false,
         options: {{ $alpineOptions ? '[]' : Js::from($normalized) }},
         value: {{ $alpineModel ? $alpineModel : Js::from($initialValue) }},
         get filteredOptions() {
             const q = this.search.trim().toLowerCase();
             if (!q) return this.options;
             return this.options.filter(o => o.label.toLowerCase().includes(q));
         },
         get currentLabel() {
             const found = this.options.find(o => String(o.value) === String(this.value));
             return found ? found.label : {{ Js::from($placeholder) }};
         },
         toggle() {
             this.open = !this.open;
             if (this.open) {
                 this.search = '';
                 this.$nextTick(() => this.$refs.searchInput?.focus());
             }
         },
         choose(val) {
             this.value = String(val);
             @if ($alpineModel)
                 {{ $alpineModel }} = String(val);
             @endif
             @if ($onChange)
                 {{ $onChange }};
             @endif
             this.open = false;
             this.search = '';
             @if ($autoSubmit)
                 this.$nextTick(() => this.$refs.hiddenInput.form?.submit());
             @endif
         }
     }"
     @if ($alpineModel || $alpineOptions)
         x-effect="
             @if ($alpineOptions) options = {{ $alpineOptions }}; @endif
             @if ($alpineModel) value = String({{ $alpineModel }} ?? ''); @endif
         "
     @endif
     @click.outside="open = false"
     @keydown.escape.window="open = false">

    @if ($name !== '')
        <input x-ref="hiddenInput" type="hidden" name="{{ $name }}" :value="value">
    @endif

    <button type="button"
            @click="toggle()"
            @mouseenter="showTriggerTip = true"
            @mouseleave="showTriggerTip = false"
            @focus="showTriggerTip = true"
            @blur="showTriggerTip = false"
            :title="currentLabel"
            :aria-expanded="open"
            class="flex min-h-[44px] w-full items-center justify-between gap-2 rounded-[10px] border-2 border-[#e5e5e5] border-b-[3px] bg-white px-3.5 py-2 text-left text-sm font-medium text-[#3c3c3c] transition-colors hover:border-[#d4d4d4] focus-visible:border-[#1cb0f6] focus-visible:outline-none">
        <span class="truncate" x-text="currentLabel"></span>
        <svg class="h-4 w-4 shrink-0 text-[#777777] transition-transform duration-150" :class="open ? 'rotate-180 text-[#0369a1]' : ''" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="m6 9 6 6 6-6"/>
        </svg>
    </button>

    <!-- Tooltip Teks Lengkap -->
    <div x-show="showTriggerTip && !open && currentLabel"
         x-transition.opacity
         style="display: none;"
         role="tooltip"
         class="pointer-events-none absolute bottom-full left-0 z-50 mb-1.5 max-w-[320px] rounded-[8px] bg-[#3c3c3c] px-2.5 py-1.5 text-xs font-medium text-white shadow-md">
        <span x-text="currentLabel"></span>
    </div>

    <div x-show="open"
         x-transition:enter="transition ease-out duration-150"
         x-transition:enter-start="opacity-0 -translate-y-1"
         x-transition:enter-end="opacity-100 translate-y-0"
         x-transition:leave="transition ease-in duration-100"
         x-transition:leave-start="opacity-100 translate-y-0"
         x-transition:leave-end="opacity-0 -translate-y-1"
         style="display: none;"
         class="absolute right-0 left-0 z-40 mt-1.5 min-w-[220px] rounded-[12px] border-2 border-[#e5e5e5] bg-white p-1.5 shadow-sm">
        @if ($isSearchable)
            <div class="mb-1.5 border-b border-[#e5e5e5] pb-1.5">
                <input x-ref="searchInput"
                       x-model="search"
                       type="search"
                       placeholder="Cari..."
                       @click.stop
                       class="min-h-[38px] w-full rounded-[8px] border-2 border-[#e5e5e5] bg-[#f7f7f7] px-2.5 text-xs text-[#3c3c3c] focus:border-[#1cb0f6] focus:bg-white focus:outline-none">
            </div>
        @endif

        <div class="max-h-56 overflow-y-auto">
            <template x-for="opt in filteredOptions" :key="opt.value">
                <button type="button"
                        @click="choose(opt.value)"
                        :title="opt.label"
                        class="flex min-h-[40px] w-full items-center justify-between gap-2 rounded-[8px] px-3 py-2 text-left text-sm transition-colors"
                        :class="String(opt.value) === String(value) ? 'bg-[#1cb0f6]/12 font-semibold text-[#0369a1]' : 'font-medium text-[#3c3c3c] hover:bg-[#f7f7f7]'">
                    <span class="whitespace-normal break-words leading-snug" x-text="opt.label"></span>
                    <svg x-show="String(opt.value) === String(value)" class="h-4 w-4 shrink-0 text-[#0369a1]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M20 6 9 17l-5-5"/>
                    </svg>
                </button>
            </template>
            <p x-show="filteredOptions.length === 0" class="px-3 py-2 text-xs text-[#777777]">Tidak ada hasil cocok.</p>
        </div>
    </div>
</div>
