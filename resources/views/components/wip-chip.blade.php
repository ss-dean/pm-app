@props(['count', 'limit' => null, 'state' => 'under'])

@php
    $classes = match ($state) {
        'over_limit' => 'bg-[#DC2626] text-[#FFFFFF]',
        'at_limit' => 'bg-[#FEF9C3] text-[#854D0E]',
        default => 'bg-[#F3F4F6] text-[#4B5563]',
    };
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-1 px-2 py-0.5 rounded-chip text-xs font-medium tabular-nums whitespace-nowrap ' . $classes]) }}>
    <span>{{ $count }}@if ($limit !== null) / {{ $limit }}@endif</span>
    @if ($state === 'over_limit')
        <span class="uppercase tracking-wider text-[10px] font-semibold">Over limit</span>
    @elseif ($state === 'at_limit')
        <span class="uppercase tracking-wider text-[10px] font-semibold">At limit</span>
    @endif
</span>
