@extends('layouts.app')

@section('page_title', 'Cấu hình hệ thống')

@section('content')
    @php
        $activeTab = request('tab', 'general');

        $tabs = [
            'general' => [
                'label' => 'Chung',
                'icon' => 'tune',
                'desc' => 'Thông tin hiển thị và thiết lập nền.',
            ],
            'omr' => [
                'label' => 'Chấm bài OMR',
                'icon' => 'fact_check',
                'desc' => 'Quy tắc chấm, cảnh báo và lưu ảnh.',
            ],
            'ai' => [
                'label' => 'AI & Claude',
                'icon' => 'psychology',
                'desc' => 'Model, token, SQL lookup và debug.',
            ],
            'prompt' => [
                'label' => 'Prompt trợ lý',
                'icon' => 'terminal',
                'desc' => 'Chỉnh system prompt và SQL planner prompt.',
            ],
            'security' => [
                'label' => 'Bảo mật',
                'icon' => 'shield_lock',
                'desc' => 'Session và quy tắc mật khẩu.',
            ],
            'ui' => [
                'label' => 'Giao diện',
                'icon' => 'palette',
                'desc' => 'Compact mode và animation.',
            ],
        ];

        $groupTitles = [
            'general' => 'Cấu hình chung',
            'omr' => 'Cấu hình chấm bài OMR',
            'ai' => 'Cấu hình AI & Claude',
            'prompt' => 'Cấu hình prompt trợ lý AI',
            'security' => 'Cấu hình bảo mật',
            'ui' => 'Cấu hình giao diện',
        ];
    @endphp

    <div class="space-y-4">
        <x-breadcrumb :items="[
            [
                'label' => 'Admin Dashboard',
                'url' => route('admin.dashboard'),
                'icon' => 'admin_panel_settings',
            ],
            [
                'label' => 'Cấu hình hệ thống',
            ],
        ]" />

        <section class="app-card ui-reveal">
            <div class="app-card-header">
                <div class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-sky-600 text-white">
                                <x-icon name="settings" class="text-[20px]" />
                            </span>

                            <div>
                                <h1 class="text-[16px] font-extrabold text-slate-900 dark:text-slate-100">
                                    Cấu hình hệ thống
                                </h1>
                                <p class="mt-0.5 text-[10px] text-slate-500 dark:text-slate-400">
                                    Thiết lập thông số vận hành, chấm bài, AI, prompt trợ lý và bảo mật.
                                </p>
                            </div>
                        </div>
                    </div>

                    <div class="flex flex-wrap gap-2">
                        <form id="reset-prompts-form" method="POST" action="{{ route('admin.settings.reset-prompts') }}">
                            @csrf
                            @method('PATCH')

                            <button type="button" data-confirm-form="reset-prompts-form"
                                data-confirm-title="Khôi phục prompt mặc định?"
                                data-confirm-message="Toàn bộ prompt trợ lý AI hiện tại sẽ được đưa về mẫu mặc định. Thao tác này có thể ảnh hưởng cách trợ lý trả lời."
                                class="inline-flex h-8 items-center justify-center gap-1 rounded-lg border border-amber-200 bg-amber-50 px-3 text-[10px] font-bold text-amber-700 transition hover:bg-amber-100 dark:border-amber-900 dark:bg-amber-950/40 dark:text-amber-300">
                                <x-icon name="restart_alt" class="text-[15px]" />
                                Khôi phục prompt
                            </button>
                        </form>

                        <button form="settings-form" type="submit"
                            class="inline-flex h-8 items-center justify-center gap-1 rounded-lg bg-sky-600 px-3 text-[10px] font-bold text-white transition hover:bg-sky-700">
                            <x-icon name="save" class="text-[15px]" />
                            Lưu cấu hình
                        </button>
                    </div>
                </div>
            </div>

            <div class="app-card-body">
                <div class="grid gap-3 md:grid-cols-2 xl:grid-cols-4">
                    <div class="rounded-lg border border-slate-200 bg-white p-3 dark:border-slate-800 dark:bg-slate-900">
                        <div class="text-[9px] font-extrabold uppercase tracking-wide text-slate-400">AI</div>
                        <div class="mt-1 flex items-center justify-between">
                            <div class="text-[14px] font-extrabold text-slate-900 dark:text-slate-100">
                                {{ ($settings['assistant_enabled'] ?? '1') === '1' ? 'Đang bật' : 'Đang tắt' }}
                            </div>
                            <x-icon name="psychology" class="text-[20px] text-sky-700 dark:text-sky-300" />
                        </div>
                    </div>

                    <div class="rounded-lg border border-slate-200 bg-white p-3 dark:border-slate-800 dark:bg-slate-900">
                        <div class="text-[9px] font-extrabold uppercase tracking-wide text-slate-400">Model</div>
                        <div class="mt-1 truncate text-[14px] font-extrabold text-slate-900 dark:text-slate-100">
                            {{ $settings['assistant_model'] ?? '--' }}
                        </div>
                        <div
                            class="mt-1 text-[10px] font-semibold {{ !empty($settings['assistant_api_key'] ?? '') ? 'text-emerald-600 dark:text-emerald-300' : 'text-slate-400' }}">
                            {{ !empty($settings['assistant_api_key'] ?? '') ? 'API key đã cấu hình' : 'Chưa có API key' }}
                        </div>
                    </div>

                    <div class="rounded-lg border border-slate-200 bg-white p-3 dark:border-slate-800 dark:bg-slate-900">
                        <div class="text-[9px] font-extrabold uppercase tracking-wide text-slate-400">OMR</div>
                        <div class="mt-1 text-[14px] font-extrabold text-slate-900 dark:text-slate-100">
                            {{ $settings['omr_default_question_count'] ?? 40 }} câu · thang
                            {{ $settings['omr_default_score_scale'] ?? 10 }}
                        </div>
                    </div>

                </div>
            </div>
        </section>

        <form id="settings-form" method="POST" action="{{ route('admin.settings.update') }}">
            @csrf
            @method('PUT')
            <input type="hidden" name="active_tab" value="{{ $activeTab }}">

            <div class="grid gap-4 xl:grid-cols-[240px_minmax(0,1fr)]">
                <aside class="app-card ui-reveal h-fit xl:sticky xl:top-20">
                    <div class="app-card-body p-2">
                        <div class="space-y-1">
                            @foreach ($tabs as $key => $tab)
                                <a href="{{ route('admin.settings.index', ['tab' => $key]) }}"
                                    class="flex items-start gap-2 rounded-lg border px-3 py-2 transition
                                    {{ $activeTab === $key
                                        ? 'border-sky-200 bg-sky-50 text-sky-700 dark:border-sky-900 dark:bg-sky-950/40 dark:text-sky-300'
                                        : 'border-transparent text-slate-600 hover:border-slate-200 hover:bg-slate-50 dark:text-slate-300 dark:hover:border-slate-800 dark:hover:bg-slate-900' }}">
                                    <x-icon :name="$tab['icon']" class="mt-0.5 text-[17px]" />
                                    <span class="min-w-0">
                                        <span class="block text-[11px] font-extrabold">{{ $tab['label'] }}</span>
                                        <span class="mt-0.5 block text-[9px] leading-4 text-slate-400">
                                            {{ $tab['desc'] }}
                                        </span>
                                    </span>
                                </a>
                            @endforeach
                        </div>
                    </div>
                </aside>

                <section class="app-card ui-reveal">
                    <div class="app-card-header">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <h2
                                    class="flex items-center gap-2 text-[14px] font-extrabold text-slate-900 dark:text-slate-100">
                                    <x-icon :name="$tabs[$activeTab]['icon'] ?? 'settings'" class="text-[18px] text-sky-700 dark:text-sky-300" />
                                    {{ $groupTitles[$activeTab] ?? 'Cấu hình' }}
                                </h2>
                                <p class="mt-1 text-[10px] text-slate-500 dark:text-slate-400">
                                    {{ $tabs[$activeTab]['desc'] ?? '' }}
                                </p>
                            </div>

                            <button type="submit"
                                class="hidden h-8 items-center justify-center gap-1 rounded-lg bg-sky-600 px-3 text-[10px] font-bold text-white transition hover:bg-sky-700 md:inline-flex">
                                <x-icon name="save" class="text-[15px]" />
                                Lưu
                            </button>
                        </div>
                    </div>

                    <div class="app-card-body">
                        @if ($activeTab === 'prompt')
                            <div
                                class="mb-4 rounded-lg border border-amber-200 bg-amber-50 p-3 text-[11px] leading-5 text-amber-800 dark:border-amber-900 dark:bg-amber-950/40 dark:text-amber-200">
                                <div class="flex items-start gap-2">
                                    <x-icon name="warning" class="text-[18px]" />
                                    <div>
                                        <div class="font-extrabold">Lưu ý khi chỉnh prompt</div>
                                        <div class="mt-0.5">
                                            Prompt sai có thể làm trợ lý trả lời sai nghiệp vụ hoặc tạo SQL chưa đúng ý.
                                            Laravel vẫn kiểm tra an toàn SQL trước khi chạy, nhưng nên giữ các quy tắc
                                            “chỉ SELECT”, “lọc teacher_id”, “không bịa dữ liệu”.
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @endif

                        <div class="space-y-3">
                            @foreach ($groups[$activeTab] ?? [] as $key => $definition)
                                @php
                                    $type = $definition['type'] ?? 'string';

                                    $dbValue = null;

                                    if (class_exists(\App\Models\SystemSetting::class)) {
                                        $dbValue = \App\Models\SystemSetting::query()
                                            ->where('key', $key)
                                            ->value('value');
                                    }

                                    $value =
                                        $dbValue !== null
                                            ? (string) $dbValue
                                            : (array_key_exists($key, $settings)
                                                ? (string) ($settings[$key] ?? '')
                                                : $definition['default'] ?? '');
                                @endphp

                                <div
                                    class="rounded-lg border border-slate-200 bg-white p-3 dark:border-slate-800 dark:bg-slate-900">
                                    <div class="flex flex-col gap-3 lg:flex-row lg:items-start lg:justify-between">
                                        <div class="min-w-0 lg:w-[260px]">
                                            <label for="setting-{{ $key }}"
                                                class="block text-[11px] font-extrabold text-slate-900 dark:text-slate-100">
                                                {{ $definition['label'] }}
                                            </label>

                                            <p class="mt-1 text-[10px] leading-4 text-slate-500 dark:text-slate-400">
                                                {{ $definition['description'] ?? '' }}
                                            </p>

                                            <div class="mt-1 font-mono text-[9px] text-slate-400">
                                                {{ $key }}
                                            </div>
                                        </div>

                                        <div class="min-w-0 flex-1">
                                            @if ($type === 'boolean')
                                                <label
                                                    class="inline-flex cursor-pointer items-center gap-2 rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 dark:border-slate-800 dark:bg-slate-950">
                                                    <input type="checkbox" name="settings[{{ $key }}]"
                                                        value="1"
                                                        class="h-4 w-4 rounded-lg border-slate-300 text-sky-700 focus:ring-sky-500"
                                                        @checked((string) $value === '1')>
                                                    <span class="text-[11px] font-bold text-slate-700 dark:text-slate-200">
                                                        Bật cấu hình này
                                                    </span>
                                                </label>
                                            @elseif ($type === 'textarea')
                                                <textarea id="setting-{{ $key }}" name="settings[{{ $key }}]"
                                                    rows="{{ $activeTab === 'prompt' ? 24 : 4 }}"
                                                    class="w-full rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 font-mono text-[11px] leading-5 text-slate-800 outline-none transition focus:border-sky-400 focus:bg-white focus:ring-4 focus:ring-sky-100 dark:border-slate-800 dark:bg-slate-950 dark:text-slate-100 dark:focus:ring-sky-950"
                                                    style="{{ $activeTab === 'prompt' ? 'min-height:350px;' : '' }}">{{ $value }}</textarea>
                                            @elseif ($type === 'secret')
                                                <input id="setting-{{ $key }}"
                                                    name="settings[{{ $key }}]" type="password" value=""
                                                    autocomplete="new-password"
                                                    placeholder="{{ $value !== '' ? 'Để trống nếu không đổi API key' : 'Nhập API key' }}"
                                                    class="h-9 w-full rounded-lg border border-slate-200 bg-slate-50 px-3 text-[12px] font-semibold text-slate-800 outline-none transition focus:border-sky-400 focus:bg-white focus:ring-4 focus:ring-sky-100 dark:border-slate-800 dark:bg-slate-950 dark:text-slate-100 dark:focus:ring-sky-950">

                                                <div
                                                    class="mt-1 flex items-center gap-1 text-[10px] font-semibold {{ $value !== '' ? 'text-emerald-600 dark:text-emerald-300' : 'text-slate-400' }}">
                                                    <x-icon :name="$value !== '' ? 'verified_user' : 'key_off'" class="text-[13px]" />
                                                    {{ $value !== '' ? 'Đã cấu hình. Để trống nếu không muốn đổi key.' : 'Chưa cấu hình API key.' }}
                                                </div>
                                            @else
                                                <input id="setting-{{ $key }}"
                                                    name="settings[{{ $key }}]"
                                                    type="{{ $type === 'number' ? 'number' : 'text' }}"
                                                    value="{{ $value }}"
                                                    class="h-9 w-full rounded-lg border border-slate-200 bg-slate-50 px-3 text-[12px] font-semibold text-slate-800 outline-none transition focus:border-sky-400 focus:bg-white focus:ring-4 focus:ring-sky-100 dark:border-slate-800 dark:bg-slate-950 dark:text-slate-100 dark:focus:ring-sky-950">
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>

                        <div
                            class="sticky bottom-3 mt-4 flex items-center justify-between rounded-lg border border-slate-200 bg-white/95 p-2 shadow-lg backdrop-blur dark:border-slate-800 dark:bg-slate-900/95">
                            <div class="text-[10px] font-semibold text-slate-500 dark:text-slate-400">
                                Sau khi lưu, hệ thống sẽ tự xóa cache cấu hình.
                            </div>

                            <button type="submit"
                                class="inline-flex h-8 items-center justify-center gap-1 rounded-lg bg-sky-600 px-3 text-[10px] font-bold text-white transition hover:bg-sky-700">
                                <x-icon name="save" class="text-[15px]" />
                                Lưu cấu hình
                            </button>
                        </div>
                    </div>
                </section>
            </div>
        </form>
    </div>
@endsection
