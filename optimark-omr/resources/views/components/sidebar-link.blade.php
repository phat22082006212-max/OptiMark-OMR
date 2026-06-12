@props([
    'href' => '#',
    'icon' => 'circle',
    'active' => false,
])

<a href="{{ $href }}"
    {{ $attributes->merge([
        'class' =>
            'sidebar-item mb-1 flex h-9 items-center gap-3 px-3 text-sm font-semibold transition-colors ' .
            ($active
                ? 'bg-blue-50 text-blue-900 border-r-2 border-blue-900 dark:bg-blue-950 dark:text-blue-200 dark:border-blue-300'
                : 'text-slate-600 hover:bg-slate-100 hover:text-blue-900 dark:text-slate-300 dark:hover:bg-slate-800 dark:hover:text-blue-200'),
    ]) }}>
    <span class="material-symbols-outlined sidebar-icon text-[20px] {{ $active ? 'fill-icon' : '' }}">
        {{ $icon }}
    </span>
    <span class="sidebar-label truncate">{{ $slot }}</span>
</a>
