@props(['priority'])

<span {{ $attributes->merge(['class' => 'inline-flex items-center px-2 py-0.5 rounded-chip text-xs font-medium whitespace-nowrap ' . $priority->badgeClasses()]) }}>
    {{ $priority->label() }}
</span>
