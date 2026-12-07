@props(['variant' => 'neutral'])

@php
    $styles = match ($variant) {
        'green' => 'bg-[#58cc02]/20 text-[#2b6600] border-[#58cc02]',
        'yellow' => 'bg-[#ffc800]/30 text-[#5c4300] border-[#d9a300]',
        'blue' => 'bg-[#1cb0f6]/15 text-[#0369a1] border-[#1cb0f6]',
        'red' => 'bg-[#ff4b4b]/15 text-[#b91c1c] border-[#ff4b4b]',
        default => 'bg-[#f7f7f7] text-[#525252] border-[#e5e5e5]',
    };
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center gap-1.5 rounded-[8px] border px-2.5 py-1 text-xs font-semibold tabular-nums {$styles}"]) }}>
    {{ $slot }}
</span>
