@props(['status'])

<span {{ $attributes->merge(['class' => 'inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium whitespace-nowrap ' . $status->badgeClasses()]) }}>
    {{ $status->label() }}
</span>
