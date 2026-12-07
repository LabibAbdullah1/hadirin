@props(['variant' => 'primary', 'type' => 'button'])

@php
    $styles = match ($variant) {
        'primary' => 'bg-[#58cc02] text-[#1f3b00] border-b-[3px] border-[#46a302] hover:bg-[#52be02] active:translate-y-[1px]',
        'yellow' => 'bg-[#ffc800] text-[#3c3c3c] border-b-[3px] border-[#d9a300] hover:bg-[#f2be00] active:translate-y-[1px]',
        'blue' => 'bg-[#1cb0f6] text-[#073047] border-b-[3px] border-[#0284c7] hover:bg-[#17a3e6] active:translate-y-[1px]',
        'danger' => 'bg-[#ff4b4b] text-white border-b-[3px] border-[#dc2626] hover:bg-[#ef4444] active:translate-y-[1px]',
        'secondary' => 'bg-white text-[#3c3c3c] border-2 border-[#e5e5e5] border-b-[3px] hover:bg-[#f7f7f7] active:translate-y-[1px]',
        default => 'bg-[#58cc02] text-[#1f3b00] border-b-[3px] border-[#46a302]',
    };
@endphp

<button type="{{ $type }}" {{ $attributes->merge(['class' => "inline-flex min-h-[44px] items-center justify-center gap-2 rounded-[12px] px-4 py-2.5 text-sm font-semibold transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#1cb0f6] disabled:cursor-not-allowed disabled:opacity-50 {$styles}"]) }}>
    {{ $slot }}
</button>
