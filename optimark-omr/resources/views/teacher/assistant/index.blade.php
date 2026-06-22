@extends('layouts.app')

@section('page_title', 'Trợ lý AI giảng viên')

@section('content')
    @php
        $pinnedConversations = $pinnedConversations ?? collect();
        $recentConversations = $recentConversations ?? collect();
        $messages = $messages ?? collect();
        $conversationTitle = $currentConversation?->title ?: 'Trợ lý AI giảng viên';
        $showSqlDebug = true;
        $assistantModelLabel = config('services.anthropic.model', 'Claude');

        if (
            class_exists(\App\Models\SystemSetting::class) &&
            \Illuminate\Support\Facades\Schema::hasTable('system_settings')
        ) {
            $showSqlDebug = \App\Models\SystemSetting::boolValue('assistant_show_sql_debug', true);
            $assistantModelLabel = \App\Models\SystemSetting::getValue('assistant_model', $assistantModelLabel);
        }

        $cleanAssistantText = function (?string $text): string {
            $text = (string) $text;
            $text = preg_replace('/\*\*(.*?)\*\*/u', '$1', $text);
            $text = preg_replace('/__(.*?)__/u', '$1', $text);
            $text = preg_replace('/^\s{0,3}#{1,6}\s+/m', '', $text);
            $text = str_replace(['**', '__', '`'], '', $text);

            return trim($text);
        };

        $linkifyAssistantText = function (?string $text) use ($cleanAssistantText): string {
            $clean = e($cleanAssistantText($text));

            return preg_replace(
                '~(\/teacher\/[A-Za-z0-9_\-\/\?\=\&\.]+)~u',
                '<a href="$1" class="font-bold text-blue-700 underline underline-offset-2 hover:text-blue-800 dark:text-blue-300 dark:hover:text-blue-200">$1</a>',
                $clean,
            );
        };

        $historySections = [
            [
                'title' => 'Ghim',
                'icon' => 'push_pin',
                'items' => $pinnedConversations,
                'pinned' => true,
            ],
            [
                'title' => 'Gần đây',
                'icon' => 'history',
                'items' => $recentConversations,
                'pinned' => false,
            ],
        ];
    @endphp

    <div
        class="teacher-assistant-page fixed inset-x-0 top-14 bottom-[5.75rem] z-10 bg-slate-50 dark:bg-slate-950 xl:left-[16rem] xl:bottom-0">
        <div class="relative flex h-full min-h-0 overflow-hidden bg-slate-50 dark:bg-slate-950">
            <div id="assistant-history-backdrop"
                class="fixed inset-0 z-[58] hidden bg-slate-950/40 backdrop-blur-sm xl:hidden"></div>

            {{-- Chat main --}}
            <section class="relative flex min-h-0 min-w-0 flex-1 flex-col bg-white dark:bg-slate-950">
                <header
                    class="flex h-16 shrink-0 items-center justify-between border-b border-slate-200 bg-white/95 px-3 backdrop-blur dark:border-slate-800 dark:bg-slate-950/95 md:px-5">
                    <div class="flex min-w-0 items-center gap-3">
                        <div
                            class="hidden h-9 w-9 shrink-0 items-center justify-center rounded-[2px] bg-blue-700 text-white shadow-sm md:flex">
                            <span class="material-symbols-outlined text-[20px]">psychology</span>
                        </div>

                        <div class="min-w-0">
                            <div
                                class="truncate text-[15px] font-extrabold text-slate-900 dark:text-slate-100 md:text-[16px]">
                                {{ $conversationTitle }}
                            </div>

                            <div class="mt-0.5 flex min-w-0 items-center gap-2">
                                <span
                                    class="inline-flex max-w-[180px] items-center gap-1 truncate rounded-[2px] bg-blue-50 px-2 py-0.5 text-[10px] font-bold text-blue-700 dark:bg-blue-950/50 dark:text-blue-300">
                                    <span class="material-symbols-outlined text-[13px]">memory</span>
                                    {{ $assistantModelLabel ?: 'Claude' }}
                                </span>

                                <span class="hidden text-[10px] font-semibold text-slate-400 sm:inline">
                                    Có quyền truy vấn dữ liệu của giảng viên hiện tại
                                </span>
                            </div>
                        </div>
                    </div>

                    <div class="flex items-center gap-2">
                        <button id="assistant-open-history" type="button"
                            class="inline-flex h-8 items-center justify-center gap-1 rounded-[2px] border border-slate-200 bg-white px-2 text-[11px] font-bold text-slate-600 transition hover:bg-slate-50 dark:border-slate-800 dark:bg-slate-900 dark:text-slate-200 dark:hover:bg-slate-800 xl:hidden">
                            <span class="material-symbols-outlined text-[16px]">manage_search</span>
                            <span class="hidden sm:inline">Lịch sử</span>
                        </button>

                        @if ($currentConversation)
                            <button type="button"
                                data-rename-action="{{ route('teacher.assistant.rename', $currentConversation) }}"
                                data-rename-title="{{ $currentConversation->title }}"
                                class="inline-flex h-8 items-center justify-center gap-1 rounded-[2px] border border-slate-200 bg-white px-3 text-[11px] font-bold text-slate-600 transition hover:bg-slate-50 dark:border-slate-800 dark:bg-slate-900 dark:text-slate-200 dark:hover:bg-slate-800">
                                <span class="material-symbols-outlined text-[15px]">edit</span>
                                <span class="hidden sm:inline">Đổi tên</span>
                            </button>
                            <form method="POST" action="{{ route('teacher.assistant.pin', $currentConversation) }}"
                                class="hidden sm:block">
                                @csrf
                                @method('PATCH')

                                <button type="submit"
                                    class="inline-flex h-8 items-center justify-center gap-1 rounded-[2px] border border-slate-200 bg-white px-3 text-[11px] font-bold text-slate-600 transition hover:bg-slate-50 dark:border-slate-800 dark:bg-slate-900 dark:text-slate-200 dark:hover:bg-slate-800">
                                    <span class="material-symbols-outlined text-[15px]">
                                        {{ $currentConversation->is_pinned ? 'keep_off' : 'push_pin' }}
                                    </span>
                                    {{ $currentConversation->is_pinned ? 'Bỏ ghim' : 'Ghim' }}
                                </button>
                            </form>

                            <form id="assistant-delete-current-{{ $currentConversation->id }}" method="POST"
                                action="{{ route('teacher.assistant.destroy', $currentConversation) }}">
                                @csrf
                                @method('DELETE')

                                <button type="button"
                                    data-confirm-form="assistant-delete-current-{{ $currentConversation->id }}"
                                    data-confirm-title="Xóa cuộc trò chuyện?"
                                    data-confirm-message="Toàn bộ tin nhắn trong cuộc trò chuyện này sẽ bị xóa. Thao tác này không thể hoàn tác."
                                    class="inline-flex h-8 items-center justify-center gap-1 rounded-[2px] border border-red-200 bg-white px-3 text-[11px] font-bold text-red-600 transition hover:bg-red-50 dark:border-red-900 dark:bg-slate-900 dark:text-red-300 dark:hover:bg-red-950/40">
                                    <span class="material-symbols-outlined text-[15px]">delete</span>
                                    <span class="hidden sm:inline">Xóa chat</span>
                                </button>
                            </form>
                        @endif
                    </div>
                </header>

                <div id="assistant-messages" data-conversation-id="{{ $currentConversation?->id }}"
                    class="min-h-0 flex-1 overflow-y-auto bg-white px-3 py-5 dark:bg-slate-950 md:px-6">
                    <div id="assistant-message-wrap" class="mx-auto flex max-w-[860px] flex-col gap-5">
                        @forelse ($messages as $message)
                            @if ($message->role === 'user')
                                @php
                                    $userBubbleText = $cleanAssistantText($message->content);
                                @endphp

                                <div class="flex justify-end">
                                    <div
                                        class="max-w-[86%] rounded-[2px] bg-blue-700 px-4 py-3 text-[13px] leading-6 text-white shadow-sm md:max-w-[72%]">
                                        <div class="break-words whitespace-pre-line">{{ $userBubbleText }}</div>
                                    </div>
                                </div>
                            @else
                                <div class="group flex items-start justify-start gap-3">
                                    <div
                                        class="mt-1 flex h-8 w-8 shrink-0 items-center justify-center rounded-[2px] border border-blue-100 bg-blue-50 text-blue-700 dark:border-blue-900 dark:bg-blue-950/50 dark:text-blue-300">
                                        <span class="material-symbols-outlined text-[18px]">psychology</span>
                                    </div>

                                    <div
                                        class="max-w-[92%] rounded-[2px] border border-slate-200 bg-slate-50 px-4 py-3 text-[13px] leading-6 text-slate-700 shadow-sm dark:border-slate-800 dark:bg-slate-900 dark:text-slate-200 md:max-w-[78%]">
                                        <div class="break-words whitespace-pre-line">{!! $linkifyAssistantText($message->content) !!}</div>

                                        @php
                                            $sqlDebug = data_get($message->meta, 'sql_debug');
                                        @endphp

                                        @if (config('app.debug') && $showSqlDebug && !empty($sqlDebug))
                                            <details
                                                class="mt-3 rounded-[2px] border border-amber-200 bg-amber-50 p-2 text-[10px] text-amber-900 dark:border-amber-900 dark:bg-amber-950/30 dark:text-amber-200">
                                                <summary
                                                    class="flex cursor-pointer list-none items-center justify-between gap-2 font-extrabold">
                                                    <span class="flex items-center gap-1">
                                                        <span class="material-symbols-outlined text-[14px]">terminal</span>
                                                        SQL debug - xem Claude lần 1 đã viết gì
                                                    </span>
                                                    <span
                                                        class="material-symbols-outlined text-[16px]">keyboard_arrow_down</span>
                                                </summary>

                                                @if (!empty($sqlDebug['planner_raw']))
                                                    <div class="mt-2 font-bold">Claude lần 1 trả raw:</div>
                                                    <pre class="mt-1 max-h-40 overflow-auto whitespace-pre-wrap rounded-[2px] bg-white p-2 text-[10px] dark:bg-slate-950">{{ $sqlDebug['planner_raw'] }}</pre>
                                                @endif

                                                @if (!empty($sqlDebug['generated_sql']))
                                                    <div class="mt-2 font-bold">SQL Claude tạo:</div>
                                                    <pre class="mt-1 max-h-40 overflow-auto whitespace-pre-wrap rounded-[2px] bg-white p-2 text-[10px] dark:bg-slate-950">{{ $sqlDebug['generated_sql'] }}</pre>
                                                @endif

                                                @if (!empty($sqlDebug['executed_sql']))
                                                    <div class="mt-2 font-bold">SQL Laravel đã chạy:</div>
                                                    <pre class="mt-1 max-h-40 overflow-auto whitespace-pre-wrap rounded-[2px] bg-white p-2 text-[10px] dark:bg-slate-950">{{ $sqlDebug['executed_sql'] }}</pre>
                                                @endif

                                                @if (isset($sqlDebug['row_count']))
                                                    <div class="mt-2">Số dòng trả về: <b>{{ $sqlDebug['row_count'] }}</b>
                                                    </div>
                                                @endif

                                                @if (!empty($sqlDebug['rows_preview']))
                                                    <div class="mt-2 font-bold">Dữ liệu mẫu:</div>
                                                    <pre class="mt-1 max-h-40 overflow-auto whitespace-pre-wrap rounded-[2px] bg-white p-2 text-[10px] dark:bg-slate-950">{{ json_encode($sqlDebug['rows_preview'], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                                                @endif

                                                @if (!empty($sqlDebug['validation_error']))
                                                    <div class="mt-2 font-bold text-red-600 dark:text-red-300">
                                                        Bị chặn: {{ $sqlDebug['validation_error'] }}
                                                    </div>
                                                @endif
                                            </details>
                                        @endif

                                        <div
                                            class="mt-3 flex items-center justify-between gap-3 border-t border-slate-200 pt-2 dark:border-slate-800">
                                            @if ($message->total_tokens > 0)
                                                <span
                                                    class="inline-flex items-center gap-1 text-[10px] font-semibold text-slate-400">
                                                    <span class="material-symbols-outlined text-[12px]">speed</span>
                                                    {{ number_format($message->total_tokens) }} tokens
                                                    @if ((float) $message->cost_usd > 0)
                                                        · ${{ number_format((float) $message->cost_usd, 6) }}
                                                    @endif
                                                </span>
                                            @else
                                                <span></span>
                                            @endif

                                            <button type="button"
                                                class="assistant-copy-btn opacity-0 transition group-hover:opacity-100"
                                                data-copy="{{ e($cleanAssistantText($message->content)) }}">
                                                <span
                                                    class="material-symbols-outlined text-[16px] text-slate-400 hover:text-blue-700">
                                                    content_copy
                                                </span>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            @endif
                        @empty
                            <div id="assistant-empty" class="py-8 md:py-12">
                                <div class="mx-auto max-w-[760px] text-center">
                                    <div
                                        class="mx-auto flex h-16 w-16 items-center justify-center rounded-[2px] border border-blue-100 bg-blue-50 text-blue-700 shadow-sm dark:border-blue-900 dark:bg-blue-950/50 dark:text-blue-300">
                                        <span class="material-symbols-outlined text-[32px]">smart_toy</span>
                                    </div>

                                    <h1
                                        class="mt-4 text-[24px] font-extrabold tracking-tight text-slate-900 dark:text-slate-100 md:text-[30px]">
                                        Trợ lý AI giảng viên
                                    </h1>

                                    <p
                                        class="mx-auto mt-2 max-w-[560px] text-[13px] leading-6 text-slate-500 dark:text-slate-400">
                                        Hỏi về kỳ thi, mã đề, nhóm thi, bài chấm, cảnh báo tô đôi, bài cần kiểm tra, công bố
                                        điểm và tra cứu sinh viên trong dữ liệu của bạn.
                                    </p>

                                    <div class="mt-8 grid grid-cols-1 gap-3 md:grid-cols-2">
                                        @foreach ([['icon' => 'manage_search', 'text' => 'Tìm sinh viên Trần Tô Khánh Nguyên'], ['icon' => 'warning', 'text' => 'Tôi còn bài nào cần kiểm tra?'], ['icon' => 'publish', 'text' => 'Nhóm thi nào chưa công bố điểm?'], ['icon' => 'analytics', 'text' => 'Ai có điểm 2.75 trong G05006?']] as $suggestion)
                                            <button type="button"
                                                class="assistant-suggestion group rounded-[2px] border border-slate-200 bg-white px-4 py-3 text-left text-[12px] font-bold text-slate-700 shadow-sm transition hover:border-blue-200 hover:bg-blue-50 hover:text-blue-700 dark:border-slate-800 dark:bg-slate-900 dark:text-slate-200 dark:hover:border-blue-900 dark:hover:bg-blue-950/40 dark:hover:text-blue-300">
                                                <span
                                                    class="mb-2 flex h-7 w-7 items-center justify-center rounded-[2px] bg-slate-100 text-slate-500 transition group-hover:bg-blue-100 group-hover:text-blue-700 dark:bg-slate-800 dark:text-slate-400 dark:group-hover:bg-blue-950 dark:group-hover:text-blue-300">
                                                    <span
                                                        class="material-symbols-outlined text-[16px]">{{ $suggestion['icon'] }}</span>
                                                </span>
                                                {{ $suggestion['text'] }}
                                            </button>
                                        @endforeach
                                    </div>
                                </div>
                            </div>
                        @endforelse
                    </div>
                </div>

                <div id="assistant-typing"
                    class="hidden shrink-0 border-t border-slate-100 bg-white px-3 py-2 dark:border-slate-900 dark:bg-slate-950 md:px-6">
                    <div class="mx-auto max-w-[860px]">
                        <details id="assistant-live-details"
                            class="rounded-[2px] border border-blue-200 bg-blue-50/70 p-3 text-[11px] text-slate-700 shadow-sm dark:border-blue-900 dark:bg-blue-950/20 dark:text-slate-200"
                            open>
                            <summary
                                class="flex cursor-pointer list-none items-center justify-between gap-3 font-extrabold">
                                <span class="flex min-w-0 items-center gap-2">
                                    <span
                                        class="flex h-7 w-7 shrink-0 items-center justify-center rounded-[2px] bg-blue-700 text-white">
                                        <span class="material-symbols-outlined text-[16px]">psychology</span>
                                    </span>

                                    <span id="assistant-live-title" class="truncate">
                                        Đang bắt đầu xử lý...
                                    </span>
                                </span>

                                <span
                                    class="flex shrink-0 items-center gap-2 text-[10px] font-bold text-blue-700 dark:text-blue-300">
                                    <span id="assistant-live-current">starting</span>
                                    <span class="material-symbols-outlined text-[16px]">keyboard_arrow_up</span>
                                </span>
                            </summary>

                            <div class="mt-3 border-t border-blue-100 pt-3 dark:border-blue-900/60">
                                <div id="assistant-live-steps" class="space-y-2"></div>

                                <div
                                    class="mt-3 rounded-[2px] border border-slate-200 bg-white p-2 dark:border-slate-800 dark:bg-slate-950">
                                    <div class="mb-1 flex items-center justify-between gap-2">
                                        <span class="text-[10px] font-extrabold uppercase tracking-wide text-slate-400">
                                            SQL / Debug thật
                                        </span>

                                        <span class="text-[9px] font-bold text-slate-400">
                                            Cập nhật liên tục từ Laravel Cache
                                        </span>
                                    </div>

                                    <pre id="assistant-live-debug"
                                        class="max-h-44 overflow-auto whitespace-pre-wrap text-[10px] leading-5 text-slate-500 dark:text-slate-400">Đang chờ backend gửi tiến độ thật...</pre>
                                </div>
                            </div>
                        </details>
                    </div>
                </div>

                <div
                    class="shrink-0 border-t border-slate-100 bg-gradient-to-t from-white via-white to-white/80 px-3 pb-4 pt-3 dark:border-slate-900 dark:from-slate-950 dark:via-slate-950 dark:to-slate-950/80 md:px-6">
                    <div class="mx-auto max-w-[860px]">
                        <form id="assistant-form">
                            @csrf

                            <div
                                class="rounded-[2px] border border-slate-300 bg-white p-2 shadow-[0_10px_24px_rgba(15,23,42,0.08)] transition focus-within:border-blue-400 focus-within:ring-4 focus-within:ring-blue-100 dark:border-slate-700 dark:bg-slate-900 dark:focus-within:ring-blue-950">
                                <div class="flex items-end gap-2">
                                    <textarea id="assistant-input" rows="1" maxlength="1200" placeholder="Nhập câu hỏi cho trợ lý..."
                                        class="max-h-[140px] min-h-[46px] flex-1 resize-none border-0 bg-transparent px-2 py-3 text-[13px] leading-6 text-slate-800 outline-none placeholder:text-slate-400 focus:ring-0 dark:text-slate-100 dark:placeholder:text-slate-500"></textarea>

                                    <button id="assistant-send" type="submit"
                                        class="flex h-10 w-10 shrink-0 items-center justify-center rounded-[2px] bg-blue-700 text-white shadow-sm transition hover:bg-blue-800 disabled:cursor-not-allowed disabled:opacity-60">
                                        <span class="material-symbols-outlined text-[20px]">send</span>
                                    </button>
                                </div>

                                <div class="flex items-center justify-between px-2 pb-1 pt-1">
                                    <span class="text-[10px] font-semibold text-slate-400">
                                        Enter để gửi, Shift + Enter để xuống dòng
                                    </span>

                                    <span class="hidden text-[10px] font-semibold text-slate-400 sm:inline">
                                        SQL an toàn · Chỉ SELECT · Lọc theo teacher_id
                                    </span>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </section>

            {{-- Desktop right history sidebar --}}
            <aside id="assistant-history-sidebar"
                class="hidden w-[280px] shrink-0 flex-col border-l border-slate-200 bg-slate-50 transition-all duration-200 dark:border-slate-800 dark:bg-slate-900 xl:flex">
                <div id="assistant-history-expanded" class="flex h-full min-h-0 flex-col">
                    <div class="border-b border-slate-200 p-2 dark:border-slate-800">
                        <div class="mb-2 flex items-center justify-between gap-2">
                            <div class="flex min-w-0 items-center gap-2">
                                <div
                                    class="flex h-8 w-8 shrink-0 items-center justify-center rounded-[2px] bg-blue-700 text-white shadow-sm">
                                    <span class="material-symbols-outlined text-[18px]">forum</span>
                                </div>

                                <div class="min-w-0">
                                    <div class="truncate text-[13px] font-extrabold text-slate-900 dark:text-slate-100">
                                        Lịch sử chat
                                    </div>
                                    <div class="truncate text-[9px] font-semibold text-slate-500 dark:text-slate-400">
                                        New chat, ghim, tìm kiếm
                                    </div>
                                </div>
                            </div>

                            <button id="assistant-collapse-history" type="button"
                                class="flex h-8 w-8 shrink-0 items-center justify-center rounded-[2px] border border-slate-200 bg-white text-slate-500 transition hover:bg-slate-100 dark:border-slate-800 dark:bg-slate-950 dark:text-slate-300 dark:hover:bg-slate-800"
                                title="Thu gọn lịch sử">
                                <span class="material-symbols-outlined text-[18px]">right_panel_close</span>
                            </button>
                        </div>

                        <div
                            class="rounded-[2px] border border-slate-200 bg-white p-2 shadow-sm dark:border-slate-800 dark:bg-slate-950">
                            <form method="POST" action="{{ route('teacher.assistant.conversations.create') }}">
                                @csrf

                                <button type="submit"
                                    class="flex h-9 w-full items-center justify-center gap-2 rounded-[2px] bg-blue-700 px-3 text-[11px] font-extrabold text-white transition hover:bg-blue-800">
                                    <span class="material-symbols-outlined text-[17px]">add</span>
                                    New chat
                                </button>
                            </form>

                            <div class="relative mt-2">
                                <span
                                    class="material-symbols-outlined absolute left-2.5 top-1/2 -translate-y-1/2 text-[16px] text-slate-400">
                                    search
                                </span>

                                <input type="text"
                                    class="assistant-history-search h-8 w-full rounded-[2px] border border-slate-200 bg-slate-50 pl-8 pr-2 text-[10px] font-semibold text-slate-700 outline-none transition placeholder:text-slate-400 focus:border-blue-400 focus:bg-white focus:ring-2 focus:ring-blue-100 dark:border-slate-800 dark:bg-slate-900 dark:text-slate-100 dark:focus:bg-slate-950 dark:focus:ring-blue-950"
                                    placeholder="Tìm cuộc trò chuyện">
                            </div>
                        </div>
                    </div>

                    <div class="min-h-0 flex-1 overflow-y-auto px-2 py-3">
                        @foreach ($historySections as $section)
                            @if ($section['items']->count() > 0)
                                <div class="mb-4">
                                    <div
                                        class="mb-2 flex items-center gap-1.5 px-1 text-[9px] font-extrabold uppercase tracking-wide text-slate-400 dark:text-slate-500">
                                        <span class="material-symbols-outlined text-[13px]">{{ $section['icon'] }}</span>
                                        {{ $section['title'] }}
                                    </div>

                                    <div class="space-y-1">
                                        @foreach ($section['items'] as $item)
                                            <div
                                                class="assistant-conversation-item group rounded-[2px] transition
                                                {{ $currentConversation?->id === $item->id
                                                    ? 'border border-blue-100 bg-blue-50 text-blue-700 dark:border-blue-900 dark:bg-blue-950/50 dark:text-blue-300'
                                                    : 'border border-transparent text-slate-600 hover:border-slate-200 hover:bg-white dark:text-slate-300 dark:hover:border-slate-800 dark:hover:bg-slate-950' }}">
                                                <div class="flex items-start gap-1 p-1">
                                                    <a href="{{ route('teacher.assistant.show', $item) }}"
                                                        class="min-w-0 flex-1 rounded-[2px] px-2 py-1.5">
                                                        <div class="flex items-center gap-2">
                                                            <span class="material-symbols-outlined shrink-0 text-[15px]">
                                                                {{ $section['pinned'] ? 'push_pin' : 'chat_bubble' }}
                                                            </span>
                                                            <span class="truncate text-[11px] font-bold">
                                                                {{ $item->title ?: 'Cuộc trò chuyện' }}
                                                            </span>
                                                        </div>

                                                        <div class="mt-0.5 pl-6 text-[8px] font-semibold text-slate-400">
                                                            {{ optional($item->last_message_at ?: $item->created_at)->format('d/m H:i') }}
                                                        </div>
                                                    </a>

                                                    <div
                                                        class="flex shrink-0 items-center gap-0.5 opacity-0 transition group-hover:opacity-100">
                                                        <button type="button"
                                                            data-rename-action="{{ route('teacher.assistant.rename', $item) }}"
                                                            data-rename-title="{{ $item->title }}"
                                                            class="flex h-6 w-6 items-center justify-center rounded-[2px] text-slate-400 hover:bg-slate-100 hover:text-blue-700 dark:hover:bg-slate-900 dark:hover:text-blue-300"
                                                            title="Đổi tên">
                                                            <span class="material-symbols-outlined text-[15px]">edit</span>
                                                        </button>
                                                        <form method="POST"
                                                            action="{{ route('teacher.assistant.pin', $item) }}">
                                                            @csrf
                                                            @method('PATCH')

                                                            <button type="submit"
                                                                class="flex h-6 w-6 items-center justify-center rounded-[2px] text-slate-400 hover:bg-slate-100 hover:text-blue-700 dark:hover:bg-slate-900 dark:hover:text-blue-300"
                                                                title="{{ $section['pinned'] ? 'Bỏ ghim' : 'Ghim' }}">
                                                                <span class="material-symbols-outlined text-[15px]">
                                                                    {{ $section['pinned'] ? 'keep_off' : 'push_pin' }}
                                                                </span>
                                                            </button>
                                                        </form>

                                                        <form id="assistant-delete-desktop-{{ $item->id }}"
                                                            method="POST"
                                                            action="{{ route('teacher.assistant.destroy', $item) }}">
                                                            @csrf
                                                            @method('DELETE')

                                                            <button type="button"
                                                                data-confirm-form="assistant-delete-desktop-{{ $item->id }}"
                                                                data-confirm-title="Xóa cuộc trò chuyện?"
                                                                data-confirm-message="Toàn bộ tin nhắn trong cuộc trò chuyện này sẽ bị xóa. Thao tác này không thể hoàn tác."
                                                                class="flex h-6 w-6 items-center justify-center rounded-[2px] text-slate-400 hover:bg-red-50 hover:text-red-600 dark:hover:bg-red-950/40 dark:hover:text-red-300"
                                                                title="Xóa">
                                                                <span
                                                                    class="material-symbols-outlined text-[15px]">delete</span>
                                                            </button>
                                                        </form>
                                                    </div>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            @endif
                        @endforeach

                        @if ($pinnedConversations->count() === 0 && $recentConversations->count() === 0)
                            <div
                                class="rounded-[2px] border border-dashed border-slate-300 bg-white px-3 py-4 text-center text-[11px] font-semibold text-slate-500 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-400">
                                Chưa có lịch sử chat.
                            </div>
                        @endif
                    </div>
                </div>

                <div id="assistant-history-collapsed" class="hidden h-full flex-col items-center gap-2 p-2">
                    <button id="assistant-expand-history" type="button"
                        class="flex h-9 w-9 items-center justify-center rounded-[2px] border border-slate-200 bg-white text-slate-600 transition hover:bg-blue-50 hover:text-blue-700 dark:border-slate-800 dark:bg-slate-950 dark:text-slate-300 dark:hover:bg-blue-950/40 dark:hover:text-blue-300"
                        title="Mở lịch sử">
                        <span class="material-symbols-outlined text-[18px]">right_panel_open</span>
                    </button>

                    <form method="POST" action="{{ route('teacher.assistant.conversations.create') }}">
                        @csrf

                        <button type="submit"
                            class="flex h-9 w-9 items-center justify-center rounded-[2px] bg-blue-700 text-white transition hover:bg-blue-800"
                            title="New chat">
                            <span class="material-symbols-outlined text-[18px]">add</span>
                        </button>
                    </form>

                    <div class="mt-1 h-px w-8 bg-slate-200 dark:bg-slate-800"></div>

                    <div class="flex h-9 w-9 items-center justify-center rounded-[2px] bg-slate-100 text-[10px] font-extrabold text-slate-500 dark:bg-slate-800 dark:text-slate-300"
                        title="Số cuộc trò chuyện">
                        {{ $pinnedConversations->count() + $recentConversations->count() }}
                    </div>
                </div>
            </aside>

            {{-- Mobile right drawer --}}
            <aside id="assistant-mobile-history"
                class="fixed inset-y-0 right-0 z-[59] hidden w-[280px] max-w-[86vw] flex-col border-l border-slate-200 bg-slate-50 shadow-2xl dark:border-slate-800 dark:bg-slate-950 xl:hidden">
                <div class="flex h-14 items-center justify-between border-b border-slate-200 px-2 dark:border-slate-800">
                    <div class="flex min-w-0 items-center gap-2">
                        <div
                            class="flex h-8 w-8 shrink-0 items-center justify-center rounded-[2px] bg-blue-700 text-white">
                            <span class="material-symbols-outlined text-[18px]">forum</span>
                        </div>

                        <div class="min-w-0">
                            <div class="truncate text-[12px] font-extrabold text-slate-900 dark:text-slate-100">
                                Lịch sử chat
                            </div>
                            <div class="truncate text-[9px] font-semibold text-slate-500 dark:text-slate-400">
                                OptiMark AI
                            </div>
                        </div>
                    </div>

                    <button id="assistant-close-history" type="button"
                        class="flex h-8 w-8 items-center justify-center rounded-[2px] text-slate-500 hover:bg-slate-200 dark:hover:bg-slate-800">
                        <span class="material-symbols-outlined text-[18px]">close</span>
                    </button>
                </div>

                <div class="border-b border-slate-200 p-2 dark:border-slate-800">
                    <div
                        class="rounded-[2px] border border-slate-200 bg-white p-2 shadow-sm dark:border-slate-800 dark:bg-slate-950">
                        <form method="POST" action="{{ route('teacher.assistant.conversations.create') }}">
                            @csrf

                            <button type="submit"
                                class="flex h-9 w-full items-center justify-center gap-2 rounded-[2px] bg-blue-700 px-3 text-[11px] font-extrabold text-white transition hover:bg-blue-800">
                                <span class="material-symbols-outlined text-[17px]">add</span>
                                New chat
                            </button>
                        </form>

                        <div class="relative mt-2">
                            <span
                                class="material-symbols-outlined absolute left-2.5 top-1/2 -translate-y-1/2 text-[16px] text-slate-400">
                                search
                            </span>

                            <input type="text"
                                class="assistant-history-search h-8 w-full rounded-[2px] border border-slate-200 bg-slate-50 pl-8 pr-2 text-[10px] font-semibold text-slate-700 outline-none transition placeholder:text-slate-400 focus:border-blue-400 focus:bg-white focus:ring-2 focus:ring-blue-100 dark:border-slate-800 dark:bg-slate-900 dark:text-slate-100 dark:focus:bg-slate-950 dark:focus:ring-blue-950"
                                placeholder="Tìm cuộc trò chuyện">
                        </div>
                    </div>
                </div>

                <div class="min-h-0 flex-1 overflow-y-auto px-2 py-3">
                    @foreach ($historySections as $section)
                        @if ($section['items']->count() > 0)
                            <div class="mb-4">
                                <div
                                    class="mb-2 flex items-center gap-1.5 px-1 text-[9px] font-extrabold uppercase tracking-wide text-slate-400 dark:text-slate-500">
                                    <span class="material-symbols-outlined text-[13px]">{{ $section['icon'] }}</span>
                                    {{ $section['title'] }}
                                </div>

                                <div class="space-y-1">
                                    @foreach ($section['items'] as $item)
                                        <div
                                            class="assistant-conversation-item group rounded-[2px] transition
                                            {{ $currentConversation?->id === $item->id
                                                ? 'border border-blue-100 bg-blue-50 text-blue-700 dark:border-blue-900 dark:bg-blue-950/50 dark:text-blue-300'
                                                : 'border border-transparent text-slate-600 hover:border-slate-200 hover:bg-white dark:text-slate-300 dark:hover:border-slate-800 dark:hover:bg-slate-950' }}">
                                            <div class="flex items-start gap-1 p-1">
                                                <a href="{{ route('teacher.assistant.show', $item) }}"
                                                    class="min-w-0 flex-1 rounded-[2px] px-2 py-1.5">
                                                    <div class="flex items-center gap-2">
                                                        <span class="material-symbols-outlined shrink-0 text-[15px]">
                                                            {{ $section['pinned'] ? 'push_pin' : 'chat_bubble' }}
                                                        </span>
                                                        <span class="truncate text-[11px] font-bold">
                                                            {{ $item->title ?: 'Cuộc trò chuyện' }}
                                                        </span>
                                                    </div>

                                                    <div class="mt-0.5 pl-6 text-[8px] font-semibold text-slate-400">
                                                        {{ optional($item->last_message_at ?: $item->created_at)->format('d/m H:i') }}
                                                    </div>
                                                </a>

                                                <div
                                                    class="flex shrink-0 items-center gap-0.5 opacity-0 transition group-hover:opacity-100">
                                                    <button type="button"
                                                        data-rename-action="{{ route('teacher.assistant.rename', $item) }}"
                                                        data-rename-title="{{ $item->title }}"
                                                        class="flex h-6 w-6 items-center justify-center rounded-[2px] text-slate-400 hover:bg-slate-100 hover:text-blue-700 dark:hover:bg-slate-900 dark:hover:text-blue-300"
                                                        title="Đổi tên">
                                                        <span class="material-symbols-outlined text-[15px]">edit</span>
                                                    </button>
                                                    <form method="POST"
                                                        action="{{ route('teacher.assistant.pin', $item) }}">
                                                        @csrf
                                                        @method('PATCH')

                                                        <button type="submit"
                                                            class="flex h-6 w-6 items-center justify-center rounded-[2px] text-slate-400 hover:bg-slate-100 hover:text-blue-700 dark:hover:bg-slate-900 dark:hover:text-blue-300"
                                                            title="{{ $section['pinned'] ? 'Bỏ ghim' : 'Ghim' }}">
                                                            <span class="material-symbols-outlined text-[15px]">
                                                                {{ $section['pinned'] ? 'keep_off' : 'push_pin' }}
                                                            </span>
                                                        </button>
                                                    </form>

                                                    <form id="assistant-delete-mobile-{{ $item->id }}" method="POST"
                                                        action="{{ route('teacher.assistant.destroy', $item) }}">
                                                        @csrf
                                                        @method('DELETE')

                                                        <button type="button"
                                                            data-confirm-form="assistant-delete-mobile-{{ $item->id }}"
                                                            data-confirm-title="Xóa cuộc trò chuyện?"
                                                            data-confirm-message="Toàn bộ tin nhắn trong cuộc trò chuyện này sẽ bị xóa. Thao tác này không thể hoàn tác."
                                                            class="flex h-6 w-6 items-center justify-center rounded-[2px] text-slate-400 hover:bg-red-50 hover:text-red-600 dark:hover:bg-red-950/40 dark:hover:text-red-300"
                                                            title="Xóa">
                                                            <span
                                                                class="material-symbols-outlined text-[15px]">delete</span>
                                                        </button>
                                                    </form>
                                                </div>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    @endforeach

                    @if ($pinnedConversations->count() === 0 && $recentConversations->count() === 0)
                        <div
                            class="rounded-[2px] border border-dashed border-slate-300 bg-white px-3 py-4 text-center text-[11px] font-semibold text-slate-500 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-400">
                            Chưa có lịch sử chat.
                        </div>
                    @endif
                </div>
            </aside>
        </div>
    </div>

    <div id="assistant-confirm-modal"
        class="fixed inset-0 z-[80] hidden items-center justify-center bg-slate-950/45 px-4 backdrop-blur-sm">
        <div
            class="w-full max-w-[380px] rounded-[2px] border border-slate-200 bg-white p-4 shadow-2xl dark:border-slate-800 dark:bg-slate-900">
            <div class="flex items-start gap-3">
                <div
                    class="flex h-10 w-10 shrink-0 items-center justify-center rounded-[2px] bg-red-50 text-red-600 dark:bg-red-950/40 dark:text-red-300">
                    <span class="material-symbols-outlined text-[22px]">delete</span>
                </div>

                <div class="min-w-0 flex-1">
                    <h3 id="assistant-confirm-title"
                        class="text-[14px] font-extrabold text-slate-900 dark:text-slate-100">
                        Xóa cuộc trò chuyện?
                    </h3>
                    <p id="assistant-confirm-message"
                        class="mt-1 text-[12px] leading-5 text-slate-500 dark:text-slate-400">
                        Thao tác này không thể hoàn tác.
                    </p>
                </div>
            </div>

            <div class="mt-4 flex justify-end gap-2">
                <button id="assistant-confirm-cancel" type="button"
                    class="inline-flex h-9 items-center justify-center rounded-[2px] border border-slate-200 bg-white px-3 text-[11px] font-bold text-slate-600 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200 dark:hover:bg-slate-800">
                    Hủy
                </button>

                <button id="assistant-confirm-submit" type="button"
                    class="inline-flex h-9 items-center justify-center rounded-[2px] bg-red-600 px-3 text-[11px] font-bold text-white hover:bg-red-700">
                    Xóa
                </button>
            </div>
        </div>
    </div>

    <div id="assistant-rename-modal"
        class="fixed inset-0 z-[81] hidden items-center justify-center bg-slate-950/45 px-4 backdrop-blur-sm">
        <div
            class="w-full max-w-[420px] rounded-[2px] border border-slate-200 bg-white p-4 shadow-2xl dark:border-slate-800 dark:bg-slate-900">
            <div class="flex items-start gap-3">
                <div
                    class="flex h-10 w-10 shrink-0 items-center justify-center rounded-[2px] bg-blue-50 text-blue-700 dark:bg-blue-950/40 dark:text-blue-300">
                    <span class="material-symbols-outlined text-[22px]">edit</span>
                </div>

                <div class="min-w-0 flex-1">
                    <h3 class="text-[14px] font-extrabold text-slate-900 dark:text-slate-100">
                        Đổi tên cuộc trò chuyện
                    </h3>
                    <p class="mt-1 text-[12px] leading-5 text-slate-500 dark:text-slate-400">
                        Tên mới sẽ hiển thị trong danh sách lịch sử chat.
                    </p>
                </div>
            </div>

            <form id="assistant-rename-form" method="POST" action="" class="mt-4">
                @csrf
                @method('PATCH')

                <label for="assistant-rename-title"
                    class="mb-1 block text-[10px] font-extrabold uppercase tracking-wide text-slate-400">
                    Tên cuộc trò chuyện
                </label>

                <input id="assistant-rename-title" name="title" type="text" maxlength="80"
                    class="h-10 w-full rounded-[2px] border border-slate-200 bg-white px-3 text-[12px] font-bold text-slate-800 outline-none transition focus:border-blue-400 focus:ring-4 focus:ring-blue-100 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100 dark:focus:ring-blue-950"
                    placeholder="Nhập tên mới...">

                <div class="mt-4 flex justify-end gap-2">
                    <button id="assistant-rename-cancel" type="button"
                        class="inline-flex h-9 items-center justify-center rounded-[2px] border border-slate-200 bg-white px-3 text-[11px] font-bold text-slate-600 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200 dark:hover:bg-slate-800">
                        Hủy
                    </button>

                    <button type="submit"
                        class="inline-flex h-9 items-center justify-center rounded-[2px] bg-blue-700 px-3 text-[11px] font-bold text-white hover:bg-blue-800">
                        Lưu tên
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const messageBox = document.getElementById('assistant-messages');
            const messageWrap = document.getElementById('assistant-message-wrap');
            const form = document.getElementById('assistant-form');
            const input = document.getElementById('assistant-input');
            const sendBtn = document.getElementById('assistant-send');
            const typing = document.getElementById('assistant-typing');

            const liveDetails = document.getElementById('assistant-live-details');
            const liveTitle = document.getElementById('assistant-live-title');
            const liveCurrent = document.getElementById('assistant-live-current');
            const liveSteps = document.getElementById('assistant-live-steps');
            const liveDebug = document.getElementById('assistant-live-debug');

            const mobileHistory = document.getElementById('assistant-mobile-history');
            const historyBackdrop = document.getElementById('assistant-history-backdrop');
            const openHistory = document.getElementById('assistant-open-history');
            const closeHistory = document.getElementById('assistant-close-history');

            const historySidebar = document.getElementById('assistant-history-sidebar');
            const collapseHistory = document.getElementById('assistant-collapse-history');
            const expandHistory = document.getElementById('assistant-expand-history');
            const historyExpanded = document.getElementById('assistant-history-expanded');
            const historyCollapsed = document.getElementById('assistant-history-collapsed');

            const confirmModal = document.getElementById('assistant-confirm-modal');
            const renameModal = document.getElementById('assistant-rename-modal');
            const renameForm = document.getElementById('assistant-rename-form');
            const renameInput = document.getElementById('assistant-rename-title');
            const renameCancel = document.getElementById('assistant-rename-cancel');
            const confirmTitle = document.getElementById('assistant-confirm-title');
            const confirmMessage = document.getElementById('assistant-confirm-message');
            const confirmCancel = document.getElementById('assistant-confirm-cancel');
            const confirmSubmit = document.getElementById('assistant-confirm-submit');

            let conversationId = messageBox?.dataset?.conversationId || '';
            let targetConfirmForm = null;
            let progressPollTimer = null;
            let currentRequestId = null;
            const canShowSqlDebug = @json(config('app.debug') && $showSqlDebug);

            const cleanText = (value) => {
                return String(value || '')
                    .replace(/\*\*(.*?)\*\*/g, '$1')
                    .replace(/__(.*?)__/g, '$1')
                    .replace(/^#{1,6}\s+/gm, '')
                    .replaceAll('**', '')
                    .replaceAll('__', '')
                    .replaceAll('`', '')
                .trim();
        };

        const escapeHtml = (value) => {
            const div = document.createElement('div');
            div.textContent = value;
            return div.innerHTML;
        };

        const linkifyInternalLinks = (value) => {
            const escaped = escapeHtml(cleanText(value));

            return escaped.replace(
                /(\/teacher\/[A-Za-z0-9_\-\/?=&.]+)/g,
                '<a href="$1" class="font-bold text-blue-700 underline underline-offset-2 hover:text-blue-800 dark:text-blue-300 dark:hover:text-blue-200">$1</a>'
            );
        };

        const scrollBottom = () => {
            if (messageBox) {
                messageBox.scrollTop = messageBox.scrollHeight;
            }
        };

        const removeEmptyState = () => {
            document.getElementById('assistant-empty')?.remove();
        };

        const formatDebugSql = (debugSql) => {
            if (!debugSql || Object.keys(debugSql).length === 0) {
                return 'Chưa có SQL/debug. Nếu câu hỏi không cần truy vấn thì phần này sẽ rỗng.';
            }

            const blocks = [];

            if (debugSql.user_message) {
                blocks.push(`Câu hỏi:\n${debugSql.user_message}`);
            }

            if (debugSql.planner_raw) {
                blocks.push(`Claude lần 1 trả raw:\n${debugSql.planner_raw}`);
            }

            if (debugSql.generated_sql) {
                blocks.push(`SQL Claude tạo:\n${debugSql.generated_sql}`);
            }

            if (debugSql.executed_sql) {
                blocks.push(`SQL Laravel đã chạy:\n${debugSql.executed_sql}`);
            }

            if (typeof debugSql.row_count !== 'undefined') {
                blocks.push(`Số dòng trả về: ${debugSql.row_count}`);
            }

            if (debugSql.rows_preview) {
                blocks.push(`Rows preview:\n${JSON.stringify(debugSql.rows_preview, null, 2)}`);
            }

            if (debugSql.validation_error) {
                blocks.push(`Lỗi validate:\n${debugSql.validation_error}`);
            }

            if (debugSql.exception) {
                blocks.push(`Exception:\n${debugSql.exception}`);
            }

            if (debugSql.planner_error_body) {
                blocks.push(`Planner error body:\n${debugSql.planner_error_body}`);
            }

            return blocks.join('\n\n--------------------\n\n');
        };

        const renderLiveProgress = (data) => {
            if (!liveSteps || !liveCurrent || !liveDebug || !liveTitle) {
                return;
            }

            liveTitle.textContent = data.title || 'Đang xử lý câu hỏi...';
            liveCurrent.textContent = data.stage || 'processing';

            const events = data.events || [];
            liveSteps.innerHTML = '';

            if (events.length === 0) {
                const row = document.createElement('div');
                row.className = 'flex items-start gap-2';

                const icon = document.createElement('span');
                icon.className =
                    'mt-0.5 flex h-5 w-5 shrink-0 animate-pulse items-center justify-center rounded-[2px] bg-blue-700 text-[10px] font-black text-white';
                icon.textContent = '•';

                const body = document.createElement('div');
                body.className = 'font-bold text-slate-500 dark:text-slate-400';
                body.textContent = 'Đang chờ Laravel gửi tiến độ thật...';

                row.appendChild(icon);
                row.appendChild(body);
                liveSteps.appendChild(row);
            }

            events.forEach((event, index) => {
                const isLast = index === events.length - 1;

                const row = document.createElement('div');
                row.className = 'flex items-start gap-2';

                const icon = document.createElement('span');
                icon.className = [
                    'mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-[2px] text-[10px] font-black',
                    isLast && !data.done ? 'animate-pulse bg-blue-700 text-white' :
                    'bg-emerald-100 text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-300',
                ].join(' ');
                icon.textContent = isLast && !data.done ? '•' : '✓';

                const body = document.createElement('div');
                body.className = 'min-w-0 flex-1';

                const title = document.createElement('div');
                title.className = isLast && !data.done ?
                    'font-extrabold text-blue-700 dark:text-blue-300' :
                    'font-bold text-slate-600 dark:text-slate-300';
                title.textContent =
                    `${event.time || ''} · ${event.title || event.stage || 'Đang xử lý'}`;

                const detail = document.createElement('div');
                detail.className =
                    'mt-0.5 break-words text-[10px] leading-5 text-slate-500 dark:text-slate-400';
                detail.textContent = event.detail || '';

                body.appendChild(title);

                if (event.detail) {
                    body.appendChild(detail);
                }

                row.appendChild(icon);
                row.appendChild(body);
                liveSteps.appendChild(row);
            });

            liveDebug.textContent = canShowSqlDebug ?
                formatDebugSql(data.sql_debug || {}) :
                'SQL debug đang bị tắt trong Cấu hình hệ thống.';
            scrollBottom();
        };

        const startLiveProgress = (requestId) => {
            currentRequestId = requestId;

            if (liveDetails) {
                liveDetails.open = true;
            }

            if (liveTitle) {
                liveTitle.textContent = 'Đang bắt đầu xử lý...';
            }

            if (liveCurrent) {
                liveCurrent.textContent = 'starting';
            }

            if (liveSteps) {
                liveSteps.innerHTML = '';
            }

            if (liveDebug) {
                liveDebug.textContent = 'Đang chờ backend gửi tiến độ thật...';
            }

            clearInterval(progressPollTimer);

            progressPollTimer = setInterval(async () => {
                if (!currentRequestId) {
                    return;
                }

                try {
                    const response = await fetch(
                        `/teacher/assistant/progress/${encodeURIComponent(currentRequestId)}`, {
                            headers: {
                                'Accept': 'application/json',
                            },
                        });

                    if (!response.ok) {
                        return;
                    }

                    const data = await response.json();
                    renderLiveProgress(data);

                    if (data.done) {
                        clearInterval(progressPollTimer);
                        progressPollTimer = null;
                    }
                } catch (error) {
                    console.warn('Không lấy được progress assistant.', error);
                }
            }, 700);
        };

        const stopLiveProgress = () => {
            clearInterval(progressPollTimer);
            progressPollTimer = null;

            if (liveTitle) {
                liveTitle.textContent = 'Đã xử lý xong';
            }

            if (liveCurrent) {
                liveCurrent.textContent = 'Hoàn tất';
            }
        };

        const setSending = (sending) => {
            if (!input || !sendBtn || !typing) {
                return;
            }

            input.disabled = sending;
            sendBtn.disabled = sending;
            typing.classList.toggle('hidden', !sending);

            if (!sending) {
                stopLiveProgress();
                typing.classList.add('hidden');
            }

            scrollBottom();
        };

        const setHistoryCollapsed = (collapsed) => {
            if (!historySidebar || !historyExpanded || !historyCollapsed) {
                return;
            }

            historySidebar.classList.toggle('w-[280px]', !collapsed);
            historySidebar.classList.toggle('w-[56px]', collapsed);

            historyExpanded.classList.toggle('hidden', collapsed);
            historyExpanded.classList.toggle('flex', !collapsed);

            historyCollapsed.classList.toggle('hidden', !collapsed);
            historyCollapsed.classList.toggle('flex', collapsed);

            localStorage.setItem('optimark-assistant-history-collapsed', collapsed ? '1' : '0');
        };

        const appendDebugDetails = (bubble, debugSql) => {
            if (!canShowSqlDebug) {
                return;
            }
            if (!debugSql || Object.keys(debugSql).length === 0) {
                return;
            }

            const details = document.createElement('details');
            details.className =
                'mt-3 rounded-[2px] border border-amber-200 bg-amber-50 p-2 text-[10px] text-amber-900 dark:border-amber-900 dark:bg-amber-950/30 dark:text-amber-200';

            const summary = document.createElement('summary');
            summary.className =
                'flex cursor-pointer list-none items-center justify-between gap-2 font-extrabold';

            const title = document.createElement('span');
            title.className = 'flex items-center gap-1';
            title.innerHTML =
                '<span class="material-symbols-outlined text-[14px]">terminal</span> SQL debug - xem Claude lần 1 đã viết gì';

            const arrow = document.createElement('span');
            arrow.className = 'material-symbols-outlined text-[16px]';
            arrow.textContent = 'keyboard_arrow_down';

            summary.appendChild(title);
            summary.appendChild(arrow);

            const pre = document.createElement('pre');
            pre.className =
                'mt-2 max-h-56 overflow-auto whitespace-pre-wrap rounded-[2px] bg-white p-2 text-[10px] leading-5 dark:bg-slate-950';
            pre.textContent = formatDebugSql(debugSql);

            details.appendChild(summary);
            details.appendChild(pre);
            bubble.appendChild(details);

            details.addEventListener('toggle', () => {
                arrow.textContent = details.open ? 'keyboard_arrow_up' : 'keyboard_arrow_down';
            });
        };

        const appendMessage = (role, text, usage = null, debugSql = null) => {
            text = cleanText(text);
            removeEmptyState();

            const row = document.createElement('div');

            if (role === 'user') {
                row.className = 'flex justify-end';

                const bubble = document.createElement('div');
                bubble.className =
                    'max-w-[86%] rounded-[2px] bg-blue-700 px-4 py-3 text-[13px] leading-6 text-white shadow-sm md:max-w-[72%]';

                const content = document.createElement('div');
                content.className = 'break-words whitespace-pre-line';
                content.textContent = text;

                bubble.appendChild(content);
                row.appendChild(bubble);
            } else {
                row.className = 'group flex items-start justify-start gap-3';

                const avatar = document.createElement('div');
                avatar.className =
                    'mt-1 flex h-8 w-8 shrink-0 items-center justify-center rounded-[2px] border border-blue-100 bg-blue-50 text-blue-700 dark:border-blue-900 dark:bg-blue-950/50 dark:text-blue-300';
                avatar.innerHTML = '<span class="material-symbols-outlined text-[18px]">psychology</span>';

                const bubble = document.createElement('div');
                bubble.className =
                    'max-w-[92%] rounded-[2px] border border-slate-200 bg-slate-50 px-4 py-3 text-[13px] leading-6 text-slate-700 shadow-sm dark:border-slate-800 dark:bg-slate-900 dark:text-slate-200 md:max-w-[78%]';

                const content = document.createElement('div');
                content.className = 'break-words whitespace-pre-line';
                content.innerHTML = linkifyInternalLinks(text);
                bubble.appendChild(content);

                appendDebugDetails(bubble, debugSql);

                const meta = document.createElement('div');
                meta.className =
                    'mt-3 flex items-center justify-between gap-3 border-t border-slate-200 pt-2 text-[10px] font-semibold text-slate-400 dark:border-slate-800';

                const token = document.createElement('span');
                token.textContent = usage && usage.total_tokens ? `${usage.total_tokens} tokens` : '';

                const copyBtn = document.createElement('button');
                copyBtn.type = 'button';
                copyBtn.className = 'assistant-copy-btn opacity-0 transition group-hover:opacity-100';
                copyBtn.dataset.copy = text;
                copyBtn.innerHTML =
                    '<span class="material-symbols-outlined text-[16px] text-slate-400 hover:text-blue-700">content_copy</span>';

                meta.appendChild(token);
                meta.appendChild(copyBtn);
                bubble.appendChild(meta);

                row.appendChild(avatar);
                row.appendChild(bubble);
            }

            messageWrap.appendChild(row);
            scrollBottom();
        };

        const sendMessage = async (message) => {
            const clean = cleanText(message);

            if (!clean) {
                return;
            }

            const requestId = crypto.randomUUID ?
                crypto.randomUUID() :
                `${Date.now()}-${Math.random().toString(16).slice(2)}`;

            appendMessage('user', clean);
            input.value = '';
            input.style.height = 'auto';
            setSending(true);
            startLiveProgress(requestId);

            try {
                const response = await fetch(@json(route('teacher.assistant.chat')), {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')
                            .getAttribute('content'),
                    },
                    body: JSON.stringify({
                        message: clean,
                        conversation_id: conversationId || null,
                        request_id: requestId,
                    }),
                });

                let data = {};

                try {
                    data = await response.json();
                } catch (error) {
                    data = {
                        reply: 'Máy chủ trả về phản hồi không hợp lệ. Vui lòng kiểm tra log Laravel.'
                    };
                }

                if (data.conversation_id) {
                    conversationId = data.conversation_id;
                    messageBox.dataset.conversationId = data.conversation_id;
                    window.history.replaceState({}, '', `/teacher/assistant/${data.conversation_id}`);
                }

                const fallbackReply = response.ok ?
                    'Trợ lý chưa tạo được nội dung phù hợp.' :
                    'Trợ lý gặp lỗi khi xử lý câu hỏi. Nội dung đã được gửi, vui lòng thử lại hoặc kiểm tra log Laravel.';

                appendMessage(
                    'assistant',
                    data.reply || fallbackReply,
                    data.usage || null,
                    canShowSqlDebug ? (data.debug_sql || null) : null
                );
            } catch (error) {
                appendMessage('assistant', 'Không gửi được tin nhắn. Vui lòng kiểm tra kết nối.');
            } finally {
                setSending(false);
                input.focus();
            }
        };

        form?.addEventListener('submit', (event) => {
            event.preventDefault();
            sendMessage(input.value);
        });

        input?.addEventListener('keydown', (event) => {
            if (event.key === 'Enter' && !event.shiftKey) {
                event.preventDefault();
                sendMessage(input.value);
            }
        });

        input?.addEventListener('input', () => {
            input.style.height = 'auto';
            input.style.height = `${Math.min(input.scrollHeight, 140)}px`;
            });

            document.querySelectorAll('.assistant-suggestion').forEach((button) => {
                button.addEventListener('click', () => {
                    sendMessage(button.textContent.trim());
                });
            });

            document.addEventListener('click', async (event) => {
                const copyBtn = event.target.closest('.assistant-copy-btn');

                if (!copyBtn) {
                    return;
                }

                try {
                    await navigator.clipboard.writeText(cleanText(copyBtn.dataset.copy || ''));
                    copyBtn.innerHTML =
                        '<span class="material-symbols-outlined text-[16px] text-emerald-600">check</span>';

                    setTimeout(() => {
                        copyBtn.innerHTML =
                            '<span class="material-symbols-outlined text-[16px] text-slate-400 hover:text-blue-700">content_copy</span>';
                    }, 1200);
                } catch (error) {
                    console.warn('Không copy được nội dung.');
                }
            });

            document.querySelectorAll('.assistant-history-search').forEach((searchInput) => {
                searchInput.addEventListener('input', () => {
                    const keyword = searchInput.value.trim().toLowerCase();

                    document.querySelectorAll('.assistant-conversation-item').forEach((item) => {
                        const text = item.textContent.toLowerCase();
                        item.classList.toggle('hidden', keyword !== '' && !text.includes(
                            keyword));
                    });
                });
            });

            const openMobileHistory = () => {
                mobileHistory?.classList.remove('hidden');
                mobileHistory?.classList.add('flex');
                historyBackdrop?.classList.remove('hidden');
            };

            const closeMobileHistory = () => {
                mobileHistory?.classList.add('hidden');
                mobileHistory?.classList.remove('flex');
                historyBackdrop?.classList.add('hidden');
            };

            openHistory?.addEventListener('click', openMobileHistory);
            closeHistory?.addEventListener('click', closeMobileHistory);
            historyBackdrop?.addEventListener('click', closeMobileHistory);

            collapseHistory?.addEventListener('click', () => setHistoryCollapsed(true));
            expandHistory?.addEventListener('click', () => setHistoryCollapsed(false));

            document.querySelectorAll('[data-confirm-form]').forEach((button) => {
                button.addEventListener('click', () => {
                    targetConfirmForm = document.getElementById(button.dataset.confirmForm);

                    if (!targetConfirmForm || !confirmModal) {
                        return;
                    }

                    confirmTitle.textContent = button.dataset.confirmTitle || 'Xác nhận thao tác';
                    confirmMessage.textContent = button.dataset.confirmMessage ||
                        'Bạn có chắc muốn thực hiện thao tác này?';

                    confirmModal.classList.remove('hidden');
                    confirmModal.classList.add('flex');
                });
            });


            const closeConfirm = () => {
                confirmModal?.classList.add('hidden');
                confirmModal?.classList.remove('flex');
                targetConfirmForm = null;
            };

            confirmCancel?.addEventListener('click', closeConfirm);

            confirmModal?.addEventListener('click', (event) => {
                if (event.target === confirmModal) {
                    closeConfirm();
                }
            });

            confirmSubmit?.addEventListener('click', () => {
                if (targetConfirmForm) {
                    targetConfirmForm.submit();
                }
            });

            document.querySelectorAll('[data-rename-action]').forEach((button) => {
                button.addEventListener('click', () => {
                    if (!renameModal || !renameForm || !renameInput) {
                        return;
                    }

                    renameForm.action = button.dataset.renameAction || '';
                    renameInput.value = button.dataset.renameTitle || '';

                    renameModal.classList.remove('hidden');
                    renameModal.classList.add('flex');

                    setTimeout(() => {
                        renameInput.focus();
                        renameInput.select();
                    }, 50);
                });
            });

            const closeRenameModal = () => {
                renameModal?.classList.add('hidden');
                renameModal?.classList.remove('flex');

                if (renameForm) {
                    renameForm.action = '';
                }
            };

            renameCancel?.addEventListener('click', closeRenameModal);

            renameModal?.addEventListener('click', (event) => {
                if (event.target === renameModal) {
                    closeRenameModal();
                }
            });

            renameForm?.addEventListener('submit', (event) => {
                const value = renameInput?.value?.trim() || '';

                if (value === '') {
                    event.preventDefault();
                    renameInput.focus();
                }
            });

            document.addEventListener('keydown', (event) => {
                if (event.key === 'Escape') {
                    closeRenameModal();
                }
            });

            setHistoryCollapsed(localStorage.getItem('optimark-assistant-history-collapsed') === '1');
            scrollBottom();
        });
    </script>
@endsection
