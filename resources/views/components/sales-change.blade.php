@props(['change', 'label' => null, 'empty' => null, 'inline' => false])
{{-- "▲ 12.5% vs November" — arrow + sign + words, so it never relies on color alone. --}}
@php
    $tag = $inline ? 'span' : 'p';
@endphp
@if ($change === null)
    <{{ $tag }} {{ $attributes->merge(['class' => ($inline ? '' : 'mt-1 ').'text-[13px] text-muted']) }}>{{ $empty ?? '—' }}</{{ $tag }}>
@else
    @php
        $up = $change > 0.05;
        $down = $change < -0.05;
        $color = $up ? 'text-forest' : ($down ? 'text-[#8A3B33]' : 'text-muted');
        $arrow = $up ? '▲' : ($down ? '▼' : '■');
        $sign = $up ? '+' : '';
    @endphp
    <{{ $tag }} {{ $attributes->merge(['class' => ($inline ? 'whitespace-nowrap ' : 'mt-1 ').'text-[13px] font-semibold '.$color]) }}>
        <span aria-hidden="true">{{ $arrow }}</span>
        <span class="sr-only">{{ $up ? 'Up' : ($down ? 'Down' : 'No change') }}</span>
        {{ $sign }}{{ number_format($change, 1) }}%@if ($label) <span class="font-normal text-muted">{{ $label }}</span>@endif
    </{{ $tag }}>
@endif
