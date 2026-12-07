@props(['label', 'value', 'meta' => null, 'accent' => 'neutral'])

@php
    $bar = match ($accent) {
        'green' => 'border-t-4 border-t-[#58cc02]',
        'yellow' => 'border-t-4 border-t-[#ffc800]',
        'blue' => 'border-t-4 border-t-[#1cb0f6]',
        'red' => 'border-t-4 border-t-[#ff4b4b]',
        default => '',
    };
@endphp

<div {{ $attributes->merge(['class' => "rounded-[12px] border-2 border-[#e5e5e5] bg-white p-5 {$bar}"]) }}>
    <p class="text-xs font-semibold text-[#525252]">{{ $label }}</p>
    <p class="mt-2 text-2xl font-bold tracking-tight text-[#3c3c3c] tabular-nums">{{ $value }}</p>
    @if ($meta)
        <p class="mt-1 text-xs text-[#777777]">{{ $meta }}</p>
    @endif
</div>
