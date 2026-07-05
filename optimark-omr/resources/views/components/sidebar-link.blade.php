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
                ? 'bg-sky-50 text-sky-900 border-r-2 border-sky-900 dark:bg-sky-950 dark:text-sky-200 dark:border-sky-300'
                : 'text-slate-600 hover:bg-slate-100 hover:text-sky-900 dark:text-slate-300 dark:hover:bg-slate-800 dark:hover:text-sky-200'),
    ]) }}>
    <x-icon :name="$icon" class="sidebar-icon text-[20px]" />
    <span class="sidebar-label truncate">{{ $slot }}</span>
</a>
