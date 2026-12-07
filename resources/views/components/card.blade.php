@props(['padding' => 'p-5'])

<div {{ $attributes->merge(['class' => "rounded-[12px] border-2 border-[#e5e5e5] bg-white {$padding}"]) }}>
    {{ $slot }}
</div>
