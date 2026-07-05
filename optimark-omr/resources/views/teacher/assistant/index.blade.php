@extends('layouts.app')

@section('page_title', 'Trợ lý AI giảng viên')

@section('content')
    @php
        $pinnedConversations = $pinnedConversations ?? collect();
        $recentConversations = $recentConversations ?? collect();
        $messages = $messages ?? collect();
        $conversationTitle = $currentConversation?->title ?: 'Trợ lý AI giảng viên';
        $assistantModelLabel = config('services.anthropic.model', 'Claude');

        if (
            class_exists(\App\Models\SystemSetting::class) &&
            \Illuminate\Support\Facades\Schema::hasTable('system_settings')
        ) {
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
                '<a href="$1" class="font-bold text-sky-700 underline underline-offset-2 hover:text-sky-800 dark:text-sky-300 dark:hover:text-sky-200">$1</a>',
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
        class="teacher-assistant-page fixed inset-x-0 top-14 bottom-[5.75rem] z-10 flex flex-col bg-slate-50 dark:bg-slate-950 xl:top-0 xl:bottom-0">

        {{-- Breadcrumb --}}
        <div class="shrink-0 px-4 pt-3 pb-2 md:px-5 xl:px-6 xl:pt-6">
            <x-breadcrumb :items="[
                ['label' => 'Dashboard', 'url' => route('teacher.dashboard'), 'icon' => 'home'],
                ['label' => 'Trợ lý AI'],
            ]" />
        </div>

        {{-- Wrapper Card để đồng bộ UI với trang Kết quả --}}
        <div class="relative flex min-h-0 flex-1 overflow-hidden px-3 pb-3 md:px-5 md:pb-5 xl:px-6 xl:pb-6">
            <div
                class="relative flex w-full flex-1 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">

                <div id="assistant-history-backdrop"
                    class="fixed inset-0 z-[58] hidden bg-slate-950/40 backdrop-blur-sm xl:hidden"></div>

                {{-- Chat main --}}
                <section class="relative flex min-h-0 min-w-0 flex-1 flex-col bg-slate-50/50 dark:bg-slate-950/50">
                    <header
                        class="flex h-16 shrink-0 items-center justify-between border-b border-slate-200 bg-white px-3 dark:border-slate-800 dark:bg-slate-900 md:px-5">
                        <div class="flex min-w-0 items-center gap-3">
                            <div
                                class="hidden h-9 w-9 shrink-0 items-center justify-center rounded-full bg-sky-700 text-white shadow-sm md:flex">
                                <x-icon name="psychology" class="text-[20px]" />
                            </div>

                            <div class="min-w-0">
                                <div
                                    class="truncate text-[15px] font-extrabold text-slate-900 dark:text-slate-100 md:text-[16px]">
                                    {{ $conversationTitle }}
                                </div>

                                <div class="mt-0.5 flex min-w-0 items-center gap-2">
                                    <span
                                        class="inline-flex max-w-[180px] items-center gap-1 truncate rounded-lg bg-sky-50 px-2 py-0.5 text-[10px] font-bold text-sky-700 dark:bg-sky-950/50 dark:text-sky-300">
                                        <x-icon name="memory" class="text-[13px]" />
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
                                class="inline-flex h-8 items-center justify-center gap-1 rounded-lg border border-slate-200 bg-white px-2 text-[11px] font-bold text-slate-600 transition hover:bg-slate-50 dark:border-slate-800 dark:bg-slate-900 dark:text-slate-200 dark:hover:bg-slate-800 xl:hidden">
                                <x-icon name="manage_search" class="text-[16px]" />
                                <span class="hidden sm:inline">Lịch sử</span>
                            </button>

                            @if ($currentConversation)
                                <button type="button"
                                    data-rename-action="{{ route('teacher.assistant.rename', $currentConversation) }}"
                                    data-rename-title="{{ $currentConversation->title }}"
                                    class="inline-flex h-8 items-center justify-center gap-1 rounded-lg border border-slate-200 bg-white px-3 text-[11px] font-bold text-slate-600 transition hover:bg-slate-50 dark:border-slate-800 dark:bg-slate-900 dark:text-slate-200 dark:hover:bg-slate-800">
                                    <x-icon name="edit" class="text-[15px]" />
                                    <span class="hidden sm:inline">Đổi tên</span>
                                </button>
                                <form method="POST" action="{{ route('teacher.assistant.pin', $currentConversation) }}"
                                    class="hidden sm:block">
                                    @csrf
                                    @method('PATCH')

                                    <button type="submit"
                                        class="inline-flex h-8 items-center justify-center gap-1 rounded-lg border border-slate-200 bg-white px-3 text-[11px] font-bold text-slate-600 transition hover:bg-slate-50 dark:border-slate-800 dark:bg-slate-900 dark:text-slate-200 dark:hover:bg-slate-800">
                                        <x-icon :name="$currentConversation->is_pinned ? 'keep_off' : 'push_pin'" class="text-[15px]" />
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
                                        class="inline-flex h-8 items-center justify-center gap-1 rounded-lg border border-red-200 bg-white px-3 text-[11px] font-bold text-red-600 transition hover:bg-red-50 dark:border-red-900 dark:bg-slate-900 dark:text-red-300 dark:hover:bg-red-950/40">
                                        <x-icon name="delete" class="text-[15px]" />
                                        <span class="hidden sm:inline">Xóa chat</span>
                                    </button>
                                </form>
                            @endif
                        </div>
                    </header>

                    <div id="assistant-messages" data-conversation-id="{{ $currentConversation?->id }}"
                        class="min-h-0 flex-1 overflow-y-auto px-3 py-5 md:px-6">
                        <div id="assistant-message-wrap" class="mx-auto flex max-w-[860px] flex-col gap-5">
                            @forelse ($messages as $message)
                                @if ($message->role === 'user')
                                    @php
                                        $userBubbleText = $cleanAssistantText($message->content);
                                    @endphp

                                    <div class="flex justify-end">
                                        <div
                                            class="max-w-[86%] rounded-2xl rounded-tr-sm bg-gradient-to-br from-sky-600 to-sky-700 px-4 py-3 text-[13px] leading-6 text-white shadow-sm md:max-w-[75%]">
                                            <div class="break-words whitespace-pre-line">{{ $userBubbleText }}</div>
                                        </div>
                                    </div>
                                @else
                                    <div class="group flex items-start justify-start gap-3">
                                        <div
                                            class="mt-1 flex h-8 w-8 shrink-0 items-center justify-center rounded-full border border-sky-100 bg-sky-50 text-sky-700 dark:border-sky-900 dark:bg-sky-950/50 dark:text-sky-300">
                                            <x-icon name="psychology" class="text-[18px]" />
                                        </div>

                                        <div
                                            class="max-w-[92%] rounded-2xl rounded-tl-sm border border-slate-200 bg-white px-4 py-3 text-[13px] leading-6 text-slate-700 shadow-sm dark:border-slate-800 dark:bg-slate-900 dark:text-slate-200 md:max-w-[85%]">
                                            <div class="break-words whitespace-pre-line">{!! $linkifyAssistantText($message->content) !!}</div>

                                            <div
                                                class="mt-3 flex items-center justify-between gap-3 border-t border-slate-100 pt-2 dark:border-slate-800">
                                                @if ($message->total_tokens > 0)
                                                    <span
                                                        class="inline-flex items-center gap-1 text-[10px] font-semibold text-slate-400">
                                                        <x-icon name="speed" class="text-[12px]" />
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
                                                    <x-icon name="content_copy" class="text-[16px] text-slate-400 hover:text-sky-700" />
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                @endif
                            @empty
                                <div id="assistant-empty" class="py-8 md:py-12">
                                    <div class="mx-auto max-w-[760px] text-center">
                                        <div
                                            class="mx-auto flex h-16 w-16 items-center justify-center rounded-full border border-sky-100 bg-white text-sky-700 shadow-sm dark:border-sky-900 dark:bg-slate-900 dark:text-sky-300">
                                            <x-icon name="smart_toy" class="text-[32px]" />
                                        </div>

                                        <h1
                                            class="mt-4 text-[24px] font-extrabold tracking-tight text-slate-900 dark:text-slate-100 md:text-[30px]">
                                            Trợ lý AI giảng viên
                                        </h1>

                                        <p
                                            class="mx-auto mt-2 max-w-[560px] text-[13px] leading-6 text-slate-500 dark:text-slate-400">
                                            Hỏi về kỳ thi, mã đề, nhóm thi, bài chấm, cảnh báo tô đôi, bài cần kiểm tra,
                                            công bố
                                            điểm và tra cứu sinh viên trong dữ liệu của bạn.
                                        </p>

                                        <div class="mt-8 grid grid-cols-1 gap-3 md:grid-cols-2">
                                            @foreach ([['icon' => 'manage_search', 'text' => 'Tìm sinh viên Trần Tô Khánh Nguyên'], ['icon' => 'warning', 'text' => 'Tôi còn bài nào cần kiểm tra?'], ['icon' => 'publish', 'text' => 'Nhóm thi nào chưa công bố điểm?'], ['icon' => 'analytics', 'text' => 'Ai có điểm 2.75 trong G05006?']] as $suggestion)
                                                <button type="button"
                                                    class="assistant-suggestion group rounded-2xl border border-slate-200 bg-white px-4 py-3 text-left text-[12px] font-bold text-slate-700 shadow-sm transition hover:border-sky-200 hover:bg-sky-50 hover:text-sky-700 dark:border-slate-800 dark:bg-slate-900 dark:text-slate-200 dark:hover:border-sky-900 dark:hover:bg-sky-950/40 dark:hover:text-sky-300">
                                                    <span
                                                        class="mb-2 flex h-7 w-7 items-center justify-center rounded-full bg-slate-100 text-slate-500 transition group-hover:bg-sky-100 group-hover:text-sky-700 dark:bg-slate-800 dark:text-slate-400 dark:group-hover:bg-sky-950 dark:group-hover:text-sky-300">
                                                        <x-icon :name="$suggestion['icon']" class="text-[16px]" />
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

                    <div id="assistant-typing" class="hidden shrink-0 bg-transparent px-3 py-2 md:px-6">
                        <div class="mx-auto max-w-[860px]">
                            <details id="assistant-live-details"
                                class="rounded-2xl border border-sky-200 bg-sky-50 p-3 text-[11px] text-slate-700 shadow-sm dark:border-sky-900 dark:bg-sky-950/40 dark:text-slate-200"
                                open>
                                <summary
                                    class="flex cursor-pointer list-none items-center justify-between gap-3 font-extrabold">
                                    <span class="flex min-w-0 items-center gap-2">
                                        <span
                                            class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-sky-700 text-white">
                                            <x-icon name="psychology" class="text-[16px]" />
                                        </span>

                                        <span id="assistant-live-title" class="truncate">
                                            Đang bắt đầu xử lý...
                                        </span>
                                    </span>

                                    <span
                                        class="flex shrink-0 items-center gap-2 text-[10px] font-bold text-sky-700 dark:text-sky-300">
                                        <span id="assistant-live-current">starting</span>
                                        <x-icon name="keyboard_arrow_up" class="text-[16px]" />
                                    </span>
                                </summary>

                                <div class="mt-3 border-t border-sky-100 pt-3 dark:border-sky-900/60">
                                    <div id="assistant-live-steps" class="space-y-2"></div>
                                </div>
                            </details>
                        </div>
                    </div>

                    <div
                        class="shrink-0 border-t border-slate-200 bg-white px-3 pb-4 pt-4 dark:border-slate-800 dark:bg-slate-900 md:px-6">
                        <div class="mx-auto max-w-[860px]">
                            <form id="assistant-form">
                                @csrf

                                <div
                                    class="relative rounded-2xl border border-slate-300 bg-slate-50 p-1.5 transition-all focus-within:border-sky-500 focus-within:bg-white focus-within:ring-4 focus-within:ring-sky-100 dark:border-slate-700 dark:bg-slate-800 dark:focus-within:border-sky-800 dark:focus-within:bg-slate-900 dark:focus-within:ring-sky-900/30">
                                    <div class="flex items-end gap-2">
                                        <textarea id="assistant-input" rows="1" maxlength="1200" placeholder="Nhập câu hỏi cho trợ lý..."
                                            class="max-h-[140px] min-h-[44px] flex-1 resize-none border-0 bg-transparent px-3 py-2.5 text-[13px] leading-6 text-slate-800 outline-none placeholder:text-slate-400 focus:ring-0 dark:text-slate-100 dark:placeholder:text-slate-500"></textarea>

                                        <button id="assistant-send" type="submit"
                                            class="mb-0.5 mr-0.5 flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-sky-600 text-white shadow-sm transition hover:bg-sky-700 disabled:cursor-not-allowed disabled:opacity-60">
                                            <x-icon name="send" class="text-[18px]" />
                                        </button>
                                    </div>
                                </div>
                                <div class="mt-2 flex items-center justify-between px-2">
                                    <span class="text-[10px] font-semibold text-slate-400">
                                        Enter để gửi, Shift + Enter để xuống dòng
                                    </span>

                                    <span class="hidden text-[10px] font-semibold text-slate-400 sm:inline">
                                        SQL an toàn · Chỉ SELECT · Lọc theo teacher_id
                                    </span>
                                </div>
                            </form>
                        </div>
                    </div>
                </section>

                {{-- Desktop right history sidebar --}}
                <aside id="assistant-history-sidebar"
                    class="hidden w-[280px] shrink-0 flex-col border-l border-slate-200 bg-white transition-all duration-300 dark:border-slate-800 dark:bg-slate-900 xl:flex">
                    <div id="assistant-history-expanded" class="flex h-full min-h-0 flex-col">
                        <div class="border-b border-slate-200 p-2 dark:border-slate-800">
                            <div class="mb-2 flex items-center justify-between gap-2">
                                <div class="flex min-w-0 items-center gap-2 px-1">
                                    <div
                                        class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-sky-50 text-sky-700 dark:bg-sky-950/50 dark:text-sky-300">
                                        <x-icon name="history" class="text-[18px]" />
                                    </div>

                                    <div class="min-w-0">
                                        <div
                                            class="truncate text-[13px] font-extrabold text-slate-900 dark:text-slate-100">
                                            Lịch sử chat
                                        </div>
                                    </div>
                                </div>

                                <button id="assistant-collapse-history" type="button"
                                    class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg text-slate-500 transition hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800"
                                    title="Thu gọn lịch sử">
                                    <x-icon name="right_panel_close" class="text-[18px]" />
                                </button>
                            </div>

                            <div
                                class="rounded-xl border border-slate-200 bg-slate-50/50 p-2 dark:border-slate-800 dark:bg-slate-900/50">
                                <form method="POST" action="{{ route('teacher.assistant.conversations.create') }}">
                                    @csrf

                                    <button type="submit"
                                        class="flex h-9 w-full items-center justify-center gap-2 rounded-lg bg-sky-700 px-3 text-[11px] font-extrabold text-white shadow-sm transition hover:bg-sky-800">
                                        <x-icon name="add" class="text-[17px]" />
                                        New chat
                                    </button>
                                </form>

                                <div class="relative mt-2">
                                    <x-icon name="search" class="absolute left-2.5 top-1/2 -translate-y-1/2 text-[16px] text-slate-400" />

                                    <input type="text"
                                        class="assistant-history-search h-8 w-full rounded-lg border border-slate-200 bg-white pl-8 pr-2 text-[10px] font-semibold text-slate-700 outline-none transition placeholder:text-slate-400 focus:border-sky-400 focus:ring-2 focus:ring-sky-100 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100 dark:focus:ring-sky-900"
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
                                            <x-icon :name="$section['icon']" class="text-[13px]" />
                                            {{ $section['title'] }}
                                        </div>

                                        <div class="space-y-1">
                                            @foreach ($section['items'] as $item)
                                                <div
                                                    class="assistant-conversation-item group rounded-xl transition
                                                    {{ $currentConversation?->id === $item->id
                                                        ? 'border border-sky-100 bg-sky-50 text-sky-700 dark:border-sky-900 dark:bg-sky-950/50 dark:text-sky-300'
                                                        : 'border border-transparent text-slate-600 hover:border-slate-200 hover:bg-slate-50 dark:text-slate-300 dark:hover:border-slate-800 dark:hover:bg-slate-900' }}">
                                                    <div class="flex items-start gap-1 p-1">
                                                        <a href="{{ route('teacher.assistant.show', $item) }}"
                                                            class="min-w-0 flex-1 rounded-lg px-2 py-1.5">
                                                            <div class="flex items-center gap-2">
                                                                <x-icon :name="$section['pinned'] ? 'push_pin' : 'chat_bubble'" class="shrink-0 text-[15px]" />
                                                                <span class="truncate text-[11px] font-bold">
                                                                    {{ $item->title ?: 'Cuộc trò chuyện' }}
                                                                </span>
                                                            </div>

                                                            <div
                                                                class="mt-0.5 pl-6 text-[8px] font-semibold text-slate-400">
                                                                {{ optional($item->last_message_at ?: $item->created_at)->format('d/m H:i') }}
                                                            </div>
                                                        </a>

                                                        <div
                                                            class="flex shrink-0 items-center gap-0.5 opacity-0 transition group-hover:opacity-100">
                                                            <button type="button"
                                                                data-rename-action="{{ route('teacher.assistant.rename', $item) }}"
                                                                data-rename-title="{{ $item->title }}"
                                                                class="flex h-6 w-6 items-center justify-center rounded-lg text-slate-400 hover:bg-white hover:shadow-sm hover:text-sky-700 dark:hover:bg-slate-800 dark:hover:text-sky-300"
                                                                title="Đổi tên">
                                                                <x-icon name="edit" class="text-[15px]" />
                                                            </button>
                                                            <form method="POST"
                                                                action="{{ route('teacher.assistant.pin', $item) }}">
                                                                @csrf
                                                                @method('PATCH')

                                                                <button type="submit"
                                                                    class="flex h-6 w-6 items-center justify-center rounded-lg text-slate-400 hover:bg-white hover:shadow-sm hover:text-sky-700 dark:hover:bg-slate-800 dark:hover:text-sky-300"
                                                                    title="{{ $section['pinned'] ? 'Bỏ ghim' : 'Ghim' }}">
                                                                    <x-icon :name="$section['pinned'] ? 'keep_off' : 'push_pin'" class="text-[15px]" />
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
                                                                    class="flex h-6 w-6 items-center justify-center rounded-lg text-slate-400 hover:bg-red-50 hover:text-red-600 dark:hover:bg-red-950/40 dark:hover:text-red-300"
                                                                    title="Xóa">
                                                                    <x-icon name="delete" class="text-[15px]" />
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
                                    class="rounded-lg border border-dashed border-slate-300 bg-slate-50 px-3 py-4 text-center text-[11px] font-semibold text-slate-500 dark:border-slate-700 dark:bg-slate-900/50 dark:text-slate-400">
                                    Chưa có lịch sử chat.
                                </div>
                            @endif
                        </div>
                    </div>

                    <div id="assistant-history-collapsed" class="hidden h-full flex-col items-center gap-3 p-2 pt-4">
                        <button id="assistant-expand-history" type="button"
                            class="flex h-9 w-9 items-center justify-center rounded-lg text-slate-500 transition hover:bg-slate-100 hover:text-sky-700 dark:text-slate-400 dark:hover:bg-slate-800 dark:hover:text-sky-300"
                            title="Mở lịch sử">
                            <x-icon name="right_panel_open" class="text-[18px]" />
                        </button>

                        <form method="POST" action="{{ route('teacher.assistant.conversations.create') }}">
                            @csrf
                            <button type="submit"
                                class="flex h-9 w-9 items-center justify-center rounded-full bg-sky-700 text-white shadow-sm transition hover:bg-sky-800"
                                title="Cuộc trò chuyện mới">
                                <x-icon name="add" class="text-[18px]" />
                            </button>
                        </form>

                        <div class="h-px w-8 bg-slate-200 dark:bg-slate-800"></div>

                        <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-slate-50 text-[10px] font-extrabold text-slate-500 dark:bg-slate-800 dark:text-slate-300"
                            title="Số cuộc trò chuyện">
                            {{ $pinnedConversations->count() + $recentConversations->count() }}
                        </div>
                    </div>
                </aside>

                {{-- Mobile right drawer --}}
                <aside id="assistant-mobile-history"
                    class="fixed inset-y-0 right-0 z-[59] hidden w-[280px] max-w-[86vw] flex-col border-l border-slate-200 bg-white shadow-2xl dark:border-slate-800 dark:bg-slate-900 xl:hidden">
                    <div
                        class="flex h-14 items-center justify-between border-b border-slate-200 px-3 dark:border-slate-800">
                        <div class="flex min-w-0 items-center gap-2">
                            <div
                                class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-sky-50 text-sky-700">
                                <x-icon name="history" class="text-[18px]" />
                            </div>

                            <div class="min-w-0">
                                <div class="truncate text-[13px] font-extrabold text-slate-900 dark:text-slate-100">
                                    Lịch sử chat
                                </div>
                            </div>
                        </div>

                        <button id="assistant-close-history" type="button"
                            class="flex h-8 w-8 items-center justify-center rounded-lg text-slate-500 hover:bg-slate-100 dark:hover:bg-slate-800">
                            <x-icon name="close" class="text-[18px]" />
                        </button>
                    </div>

                    <div class="border-b border-slate-200 p-2 dark:border-slate-800">
                        <div
                            class="rounded-xl border border-slate-200 bg-slate-50/50 p-2 dark:border-slate-800 dark:bg-slate-900/50">
                            <form method="POST" action="{{ route('teacher.assistant.conversations.create') }}">
                                @csrf

                                <button type="submit"
                                    class="flex h-9 w-full items-center justify-center gap-2 rounded-lg bg-sky-700 px-3 text-[11px] font-extrabold text-white shadow-sm transition hover:bg-sky-800">
                                    <x-icon name="add" class="text-[17px]" />
                                    New chat
                                </button>
                            </form>

                            <div class="relative mt-2">
                                <x-icon name="search" class="absolute left-2.5 top-1/2 -translate-y-1/2 text-[16px] text-slate-400" />

                                <input type="text"
                                    class="assistant-history-search h-8 w-full rounded-lg border border-slate-200 bg-white pl-8 pr-2 text-[10px] font-semibold text-slate-700 outline-none transition placeholder:text-slate-400 focus:border-sky-400 focus:ring-2 focus:ring-sky-100 dark:border-slate-800 dark:bg-slate-950 dark:text-slate-100 dark:focus:ring-sky-900"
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
                                        <x-icon :name="$section['icon']" class="text-[13px]" />
                                        {{ $section['title'] }}
                                    </div>

                                    <div class="space-y-1">
                                        @foreach ($section['items'] as $item)
                                            <div
                                                class="assistant-conversation-item group rounded-xl transition
                                                {{ $currentConversation?->id === $item->id
                                                    ? 'border border-sky-100 bg-sky-50 text-sky-700 dark:border-sky-900 dark:bg-sky-950/50 dark:text-sky-300'
                                                    : 'border border-transparent text-slate-600 hover:border-slate-200 hover:bg-slate-50 dark:text-slate-300 dark:hover:border-slate-800 dark:hover:bg-slate-900' }}">
                                                <div class="flex items-start gap-1 p-1">
                                                    <a href="{{ route('teacher.assistant.show', $item) }}"
                                                        class="min-w-0 flex-1 rounded-lg px-2 py-1.5">
                                                        <div class="flex items-center gap-2">
                                                            <x-icon :name="$section['pinned'] ? 'push_pin' : 'chat_bubble'" class="shrink-0 text-[15px]" />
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
                                                            class="flex h-6 w-6 items-center justify-center rounded-lg text-slate-400 hover:bg-white hover:shadow-sm hover:text-sky-700 dark:hover:bg-slate-800 dark:hover:text-sky-300"
                                                            title="Đổi tên">
                                                            <x-icon name="edit" class="text-[15px]" />
                                                        </button>
                                                        <form method="POST"
                                                            action="{{ route('teacher.assistant.pin', $item) }}">
                                                            @csrf
                                                            @method('PATCH')

                                                            <button type="submit"
                                                                class="flex h-6 w-6 items-center justify-center rounded-lg text-slate-400 hover:bg-white hover:shadow-sm hover:text-sky-700 dark:hover:bg-slate-800 dark:hover:text-sky-300"
                                                                title="{{ $section['pinned'] ? 'Bỏ ghim' : 'Ghim' }}">
                                                                <x-icon :name="$section['pinned'] ? 'keep_off' : 'push_pin'" class="text-[15px]" />
                                                            </button>
                                                        </form>

                                                        <form id="assistant-delete-mobile-{{ $item->id }}"
                                                            method="POST"
                                                            action="{{ route('teacher.assistant.destroy', $item) }}">
                                                            @csrf
                                                            @method('DELETE')

                                                            <button type="button"
                                                                data-confirm-form="assistant-delete-mobile-{{ $item->id }}"
                                                                data-confirm-title="Xóa cuộc trò chuyện?"
                                                                data-confirm-message="Toàn bộ tin nhắn trong cuộc trò chuyện này sẽ bị xóa. Thao tác này không thể hoàn tác."
                                                                class="flex h-6 w-6 items-center justify-center rounded-lg text-slate-400 hover:bg-red-50 hover:text-red-600 dark:hover:bg-red-950/40 dark:hover:text-red-300"
                                                                title="Xóa">
                                                                <x-icon name="delete" class="text-[15px]" />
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
                                class="rounded-lg border border-dashed border-slate-300 bg-slate-50 px-3 py-4 text-center text-[11px] font-semibold text-slate-500 dark:border-slate-700 dark:bg-slate-900/50 dark:text-slate-400">
                                Chưa có lịch sử chat.
                            </div>
                        @endif
                    </div>
                </aside>
            </div>
        </div>
    </div>

    <div id="assistant-confirm-modal"
        class="fixed inset-0 z-[80] hidden items-center justify-center bg-slate-950/45 px-4 backdrop-blur-sm">
        <div
            class="w-full max-w-[380px] rounded-2xl border border-slate-200 bg-white p-5 shadow-2xl dark:border-slate-800 dark:bg-slate-900">
            <div class="flex items-start gap-4">
                <div
                    class="flex h-12 w-12 shrink-0 items-center justify-center rounded-full bg-red-50 text-red-600 dark:bg-red-950/40 dark:text-red-300">
                    <x-icon name="delete" class="text-[24px]" />
                </div>

                <div class="min-w-0 flex-1 pt-0.5">
                    <h3 id="assistant-confirm-title"
                        class="text-[15px] font-extrabold text-slate-900 dark:text-slate-100">
                        Xóa cuộc trò chuyện?
                    </h3>
                    <p id="assistant-confirm-message"
                        class="mt-1.5 text-[13px] leading-5 text-slate-500 dark:text-slate-400">
                        Thao tác này không thể hoàn tác.
                    </p>
                </div>
            </div>

            <div class="mt-6 flex justify-end gap-2">
                <button id="assistant-confirm-cancel" type="button"
                    class="inline-flex h-9 items-center justify-center rounded-lg border border-slate-200 bg-white px-4 text-[12px] font-bold text-slate-600 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200 dark:hover:bg-slate-800">
                    Hủy
                </button>

                <button id="assistant-confirm-submit" type="button"
                    class="inline-flex h-9 items-center justify-center rounded-lg bg-red-600 px-4 text-[12px] font-bold text-white hover:bg-red-700 shadow-sm">
                    Xóa
                </button>
            </div>
        </div>
    </div>

    <div id="assistant-rename-modal"
        class="fixed inset-0 z-[81] hidden items-center justify-center bg-slate-950/45 px-4 backdrop-blur-sm">
        <div
            class="w-full max-w-[420px] rounded-2xl border border-slate-200 bg-white p-5 shadow-2xl dark:border-slate-800 dark:bg-slate-900">
            <div class="flex items-start gap-4">
                <div
                    class="flex h-12 w-12 shrink-0 items-center justify-center rounded-full bg-sky-50 text-sky-700 dark:bg-sky-950/40 dark:text-sky-300">
                    <x-icon name="edit" class="text-[24px]" />
                </div>

                <div class="min-w-0 flex-1 pt-0.5">
                    <h3 class="text-[15px] font-extrabold text-slate-900 dark:text-slate-100">
                        Đổi tên cuộc trò chuyện
                    </h3>
                    <p class="mt-1text-[13px] leading-5 text-slate-500 dark:text-slate-400">
                        Tên mới sẽ hiển thị trong danh sách lịch sử chat.
                    </p>
                </div>
            </div>

            <form id="assistant-rename-form" method="POST" action="" class="mt-6">
                @csrf
                @method('PATCH')

                <label for="assistant-rename-title"
                    class="mb-1.5 block text-[11px] font-extrabold uppercase tracking-wide text-slate-500 dark:text-slate-400">
                    Tên cuộc trò chuyện
                </label>

                <input id="assistant-rename-title" name="title" type="text" maxlength="80"
                    class="h-10 w-full rounded-xl border border-slate-200 bg-white px-3 text-[13px] font-bold text-slate-800 outline-none transition focus:border-sky-400 focus:ring-4 focus:ring-sky-100 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100 dark:focus:ring-sky-900/30"
                    placeholder="Nhập tên mới...">

                <div class="mt-5 flex justify-end gap-2">
                    <button id="assistant-rename-cancel" type="button"
                        class="inline-flex h-9 items-center justify-center rounded-lg border border-slate-200 bg-white px-4 text-[12px] font-bold text-slate-600 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200 dark:hover:bg-slate-800">
                        Hủy
                    </button>

                    <button type="submit"
                        class="inline-flex h-9 items-center justify-center rounded-lg bg-sky-700 px-4 text-[12px] font-bold text-white hover:bg-sky-800 shadow-sm">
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
                '<a href="$1" class="font-bold text-sky-700 underline underline-offset-2 hover:text-sky-800 dark:text-sky-300 dark:hover:text-sky-200">$1</a>'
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

        const renderLiveProgress = (data) => {
            if (!liveSteps || !liveCurrent || !liveTitle) {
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
                    'mt-0.5 flex h-5 w-5 shrink-0 animate-pulse items-center justify-center rounded-lg bg-sky-700 text-[10px] font-black text-white';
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
                    'mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-lg text-[10px] font-black',
                    isLast && !data.done ? 'animate-pulse bg-sky-700 text-white' :
                    'bg-emerald-100 text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-300',
                ].join(' ');
                icon.textContent = isLast && !data.done ? '•' : '✓';

                const body = document.createElement('div');
                body.className = 'min-w-0 flex-1';

                const title = document.createElement('div');
                title.className = isLast && !data.done ?
                    'font-extrabold text-sky-700 dark:text-sky-300' :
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

        const appendMessage = (role, text, usage = null) => {
            text = cleanText(text);
            removeEmptyState();

            const row = document.createElement('div');

            if (role === 'user') {
                row.className = 'flex justify-end';

                const bubble = document.createElement('div');
                bubble.className =
                    'max-w-[86%] rounded-2xl rounded-tr-sm bg-gradient-to-br from-sky-600 to-sky-700 px-4 py-3 text-[13px] leading-6 text-white shadow-sm md:max-w-[75%]';

                const content = document.createElement('div');
                content.className = 'break-words whitespace-pre-line';
                content.textContent = text;

                bubble.appendChild(content);
                row.appendChild(bubble);
            } else {
                row.className = 'group flex items-start justify-start gap-3';

                const avatar = document.createElement('div');
                avatar.className =
                    'mt-1 flex h-8 w-8 shrink-0 items-center justify-center rounded-full border border-sky-100 bg-sky-50 text-sky-700 dark:border-sky-900 dark:bg-sky-950/50 dark:text-sky-300';
                avatar.innerHTML = '<i data-lucide="brain" class="h-[18px] w-[18px]"></i>';

                const bubble = document.createElement('div');
                bubble.className =
                    'max-w-[92%] rounded-2xl rounded-tl-sm border border-slate-200 bg-white px-4 py-3 text-[13px] leading-6 text-slate-700 shadow-sm dark:border-slate-800 dark:bg-slate-900 dark:text-slate-200 md:max-w-[85%]';

                const content = document.createElement('div');
                content.className = 'break-words whitespace-pre-line';
                content.innerHTML = linkifyInternalLinks(text);
                bubble.appendChild(content);

                const meta = document.createElement('div');
                meta.className =
                    'mt-3 flex items-center justify-between gap-3 border-t border-slate-100 pt-2 text-[10px] font-semibold text-slate-400 dark:border-slate-800';

                const token = document.createElement('span');
                token.textContent = usage && usage.total_tokens ? `${usage.total_tokens} tokens` : '';

                const copyBtn = document.createElement('button');
                copyBtn.type = 'button';
                copyBtn.className = 'assistant-copy-btn opacity-0 transition group-hover:opacity-100';
                copyBtn.dataset.copy = text;
                copyBtn.innerHTML =
                    '<i data-lucide="copy" class="h-4 w-4 text-slate-400 hover:text-sky-600"></i>';

                meta.appendChild(token);
                meta.appendChild(copyBtn);
                bubble.appendChild(meta);

                row.appendChild(avatar);
                row.appendChild(bubble);
            }

            messageWrap.appendChild(row);
            window.renderIcons?.();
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
                    data.usage || null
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
                        '<i data-lucide="check" class="h-4 w-4 text-emerald-600"></i>';
                    window.renderIcons();

                    setTimeout(() => {
                        copyBtn.innerHTML =
                            '<i data-lucide="copy" class="h-4 w-4 text-slate-400 hover:text-sky-600"></i>';
                        window.renderIcons();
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
