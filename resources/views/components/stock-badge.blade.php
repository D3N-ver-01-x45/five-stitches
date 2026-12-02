@props(['product'])
{{-- Made to order (gray) · in stock (green) · low (amber) · sold out (red) --}}
@php
    $classes = match (true) {
        ! $product->track_stock => 'bg-[#EEEBE4] text-muted',
        $product->isSoldOut() => 'bg-[#FBE3E0] text-[#8A3B33]',
        $product->isLowStock() => 'bg-[#F6E5C6] text-[#5E3F0C]',
        default => 'bg-sage-light text-[#2C4537]',
    };
@endphp
<span {{ $attributes->merge(['class' => 'inline-flex items-center whitespace-nowrap rounded-full px-2.5 py-1 text-[13px] font-semibold leading-none '.$classes]) }}>
    {{ $product->stockLabel() }}
</span>
