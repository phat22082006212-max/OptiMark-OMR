@if (!empty($items))
    <nav aria-label="Breadcrumb" class="flex items-center gap-1 text-[10px] text-slate-500 dark:text-slate-400">
        @foreach ($items as $index => $item)
            @php
                $isLast = $index === count($items) - 1;
                $icon = $item['icon'] ?? null;
                $label = $item['label'] ?? '';
                $url = $item['url'] ?? null;
            @endphp

            @if ($index > 0)
                <span class="material-symbols-outlined text-[14px] text-slate-400 dark:text-slate-500">
                    chevron_right
                </span>
            @endif

            @if (!$isLast && $url)
                <a href="{{ $url }}"
                    class="inline-flex items-center gap-1 font-medium transition hover:text-blue-700 dark:hover:text-blue-300">
                    @if ($icon)
                        <span class="material-symbols-outlined text-[14px]">{{ $icon }}</span>
                    @endif

                    <span>{{ $label }}</span>
                </a>
            @else
                <span class="inline-flex items-center gap-1 font-semibold text-slate-700 dark:text-slate-200">
                    @if ($icon)
                        <span class="material-symbols-outlined text-[14px]">{{ $icon }}</span>
                    @endif

                    <span>{{ $label }}</span>
                </span>
            @endif
        @endforeach
    </nav>
@endif
