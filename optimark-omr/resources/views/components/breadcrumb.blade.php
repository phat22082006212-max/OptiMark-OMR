@if (!empty($items))
    <nav aria-label="Breadcrumb" class="flex items-center gap-1.5 text-[12px] text-slate-500 dark:text-slate-400">
        @foreach ($items as $index => $item)
            @php
                $isLast = $index === count($items) - 1;
                $icon = $item['icon'] ?? null;
                $label = $item['label'] ?? '';
                $url = $item['url'] ?? null;
            @endphp

            @if ($index > 0)
                <x-icon name="chevron_right" class="text-[15px] text-slate-300 dark:text-slate-600" />
            @endif

            @if (!$isLast && $url)
                <a href="{{ $url }}"
                    class="inline-flex items-center gap-1.5 font-medium transition hover:text-sky-600 dark:hover:text-sky-400">
                    @if ($icon)
                        <x-icon :name="$icon" class="text-[15px]" />
                    @endif

                    <span>{{ $label }}</span>
                </a>
            @else
                <span class="inline-flex items-center gap-1.5 font-semibold text-slate-700 dark:text-slate-200">
                    @if ($icon)
                        <x-icon :name="$icon" class="text-[15px]" />
                    @endif

                    <span>{{ $label }}</span>
                </span>
            @endif
        @endforeach
    </nav>
@endif
