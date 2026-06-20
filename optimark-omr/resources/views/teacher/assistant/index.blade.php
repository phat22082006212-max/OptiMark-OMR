@extends('layouts.app')

@section('page_title', 'Trợ lý AI giảng viên')

@section('content')
    @php
        $pinnedConversations = $pinnedConversations ?? collect();
        $recentConversations = $recentConversations ?? collect();
        $messages = $messages ?? collect();
        $conversationTitle = $currentConversation?->title ?: 'Trợ lý AI giảng viên';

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

        $historyPanels = [
            [
                'scope' => 'mobile',
                'aside_id' => 'assistant-mobile-history',
                'is_mobile' => true,
                'class' =>
                    'fixed inset-y-0 left-0 z-[59] hidden w-[280px] max-w-[84vw] flex-col border-r border-slate-200 bg-slate-50 shadow-2xl dark:border-slate-800 dark:bg-slate-950 xl:hidden',
                'body_class' => 'flex-1 overflow-y-auto px-2 pb-4',
                'controls_class' => 'p-2',
            ],
            [
                'scope' => 'desktop',
                'aside_id' => null,
                'is_mobile' => false,
                'class' =>
                    'hidden w-[260px] shrink-0 flex-col border-r border-slate-200 bg-slate-50 dark:border-slate-800 dark:bg-slate-900 xl:flex',
                'body_class' => 'flex-1 overflow-y-auto px-2 py-3',
                'controls_class' => 'border-b border-slate-200 p-2 dark:border-slate-800',
            ],
        ];
    @endphp

    <div
        class="teacher-assistant-page fixed inset-x-0 top-14 bottom-[5.75rem] z-10 bg-white dark:bg-slate-950 xl:left-[16rem] xl:bottom-0">
        <div class="relative flex h-full min-h-0 overflow-hidden bg-white dark:bg-slate-950">
            <div id="assistant-history-backdrop"
                class="fixed inset-0 z-[58] hidden bg-slate-950/40 backdrop-blur-sm xl:hidden"></div>

            @foreach ($historyPanels as $panel)
                <aside id="{{ $panel['aside_id'] }}" class="{{ $panel['class'] }}">
                    @if ($panel['is_mobile'])
                        <div
                            class="flex h-14 items-center justify-between border-b border-slate-200 px-2 dark:border-slate-800">
                            <div class="flex min-w-0 items-center gap-2">
                                <div
                                    class="flex h-8 w-8 shrink-0 items-center justify-center rounded-[2px] bg-blue-700 text-white">
                                    <span class="material-symbols-outlined text-[18px]">smart_toy</span>
                                </div>

                                <div class="min-w-0">
                                    <div class="truncate text-[12px] font-extrabold text-slate-900 dark:text-slate-100">
                                        OptiMark AI
                                    </div>
                                    <div class="truncate text-[9px] font-semibold text-slate-500 dark:text-slate-400">
                                        Academic Assistant
                                    </div>
                                </div>
                            </div>

                            <button id="assistant-close-history" type="button"
                                class="flex h-8 w-8 items-center justify-center rounded-[2px] text-slate-500 hover:bg-slate-200 dark:hover:bg-slate-800">
                                <span class="material-symbols-outlined text-[18px]">close</span>
                            </button>
                        </div>
                    @endif

                    <div class="{{ $panel['controls_class'] }}">
                        @if (!$panel['is_mobile'])
                            <div class="mb-2 flex items-center gap-2 px-1">
                                <div
                                    class="flex h-8 w-8 shrink-0 items-center justify-center rounded-[2px] bg-blue-700 text-white">
                                    <span class="material-symbols-outlined text-[18px]">smart_toy</span>
                                </div>

                                <div class="min-w-0">
                                    <div class="truncate text-[13px] font-extrabold text-blue-700 dark:text-blue-300">
                                        OptiMark AI
                                    </div>
                                    <div class="truncate text-[9px] font-semibold text-slate-500 dark:text-slate-400">
                                        Academic Assistant
                                    </div>
                                </div>
                            </div>
                        @endif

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

                    <div class="{{ $panel['body_class'] }}">
                        @if ($pinnedConversations->count() > 0)
                            <div class="mb-4">
                                <div
                                    class="mb-2 flex items-center gap-1.5 px-1 text-[9px] font-extrabold uppercase tracking-wide text-slate-400 dark:text-slate-500">
                                    <span class="material-symbols-outlined text-[13px]">push_pin</span>
                                    Ghim
                                </div>

                                <div class="space-y-1">
                                    @foreach ($pinnedConversations as $item)
                                        <div
                                            class="assistant-conversation-item group rounded-[2px] transition
                                            {{ $currentConversation?->id === $item->id
                                                ? 'border border-blue-100 bg-blue-50 text-blue-700 dark:border-blue-900 dark:bg-blue-950/50 dark:text-blue-300'
                                                : 'border border-transparent text-slate-600 hover:border-slate-200 hover:bg-white dark:text-slate-300 dark:hover:border-slate-800 dark:hover:bg-slate-950' }}">
                                            <div class="flex items-start gap-1 p-1">
                                                <a href="{{ route('teacher.assistant.show', $item) }}"
                                                    class="min-w-0 flex-1 rounded-[2px] px-2 py-1.5">
                                                    <div class="flex items-center gap-2">
                                                        <span
                                                            class="material-symbols-outlined shrink-0 text-[15px]">push_pin</span>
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
                                                    <form method="POST"
                                                        action="{{ route('teacher.assistant.pin', $item) }}">
                                                        @csrf
                                                        @method('PATCH')

                                                        <button type="submit"
                                                            class="flex h-6 w-6 items-center justify-center rounded-[2px] text-slate-400 hover:bg-slate-100 hover:text-blue-700 dark:hover:bg-slate-900 dark:hover:text-blue-300"
                                                            title="Bỏ ghim">
                                                            <span
                                                                class="material-symbols-outlined text-[15px]">keep_off</span>
                                                        </button>
                                                    </form>

                                                    <form id="assistant-delete-{{ $panel['scope'] }}-{{ $item->id }}"
                                                        method="POST"
                                                        action="{{ route('teacher.assistant.destroy', $item) }}">
                                                        @csrf
                                                        @method('DELETE')

                                                        <button type="button"
                                                            data-confirm-form="assistant-delete-{{ $panel['scope'] }}-{{ $item->id }}"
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

                        <div>
                            <div
                                class="mb-2 flex items-center gap-1.5 px-1 text-[9px] font-extrabold uppercase tracking-wide text-slate-400 dark:text-slate-500">
                                <span class="material-symbols-outlined text-[13px]">history</span>
                                Gần đây
                            </div>

                            @if ($recentConversations->count() > 0)
                                <div class="space-y-1">
                                    @foreach ($recentConversations as $item)
                                        <div
                                            class="assistant-conversation-item group rounded-[2px] transition
                                            {{ $currentConversation?->id === $item->id
                                                ? 'border border-blue-100 bg-blue-50 text-blue-700 dark:border-blue-900 dark:bg-blue-950/50 dark:text-blue-300'
                                                : 'border border-transparent text-slate-600 hover:border-slate-200 hover:bg-white dark:text-slate-300 dark:hover:border-slate-800 dark:hover:bg-slate-950' }}">
                                            <div class="flex items-start gap-1 p-1">
                                                <a href="{{ route('teacher.assistant.show', $item) }}"
                                                    class="min-w-0 flex-1 rounded-[2px] px-2 py-1.5">
                                                    <div class="flex items-center gap-2">
                                                        <span
                                                            class="material-symbols-outlined shrink-0 text-[15px]">chat_bubble</span>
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
                                                    <form method="POST"
                                                        action="{{ route('teacher.assistant.pin', $item) }}">
                                                        @csrf
                                                        @method('PATCH')

                                                        <button type="submit"
                                                            class="flex h-6 w-6 items-center justify-center rounded-[2px] text-slate-400 hover:bg-slate-100 hover:text-blue-700 dark:hover:bg-slate-900 dark:hover:text-blue-300"
                                                            title="Ghim">
                                                            <span
                                                                class="material-symbols-outlined text-[15px]">push_pin</span>
                                                        </button>
                                                    </form>

                                                    <form id="assistant-delete-{{ $panel['scope'] }}-{{ $item->id }}"
                                                        method="POST"
                                                        action="{{ route('teacher.assistant.destroy', $item) }}">
                                                        @csrf
                                                        @method('DELETE')

                                                        <button type="button"
                                                            data-confirm-form="assistant-delete-{{ $panel['scope'] }}-{{ $item->id }}"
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
                            @else
                                <div
                                    class="rounded-[2px] border border-dashed border-slate-300 bg-white px-3 py-4 text-center text-[11px] font-semibold text-slate-500 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-400">
                                    Chưa có lịch sử chat.
                                </div>
                            @endif
                        </div>
                    </div>
                </aside>
            @endforeach

            <section class="relative flex min-h-0 min-w-0 flex-1 flex-col bg-white dark:bg-slate-950">
                <header
                    class="flex h-16 shrink-0 items-center justify-between border-b border-slate-200 bg-white/95 px-3 backdrop-blur dark:border-slate-800 dark:bg-slate-950/95 md:px-5">
                    <div class="flex min-w-0 items-center gap-3">
                        <button id="assistant-open-history" type="button"
                            class="flex h-9 w-9 shrink-0 items-center justify-center rounded-[2px] text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800 xl:hidden">
                            <span class="material-symbols-outlined text-[21px]">menu</span>
                        </button>

                        <div class="min-w-0">
                            <div
                                class="truncate text-[15px] font-extrabold text-slate-900 dark:text-slate-100 md:text-[16px]">
                                {{ $conversationTitle }}
                            </div>

                            <div class="mt-0.5 flex items-center gap-2">
                                <span
                                    class="inline-flex items-center gap-1 rounded-[2px] bg-blue-50 px-2 py-0.5 text-[10px] font-bold text-blue-700 dark:bg-blue-950/50 dark:text-blue-300">
                                    <span class="material-symbols-outlined text-[13px]">psychology</span>
                                    {{ config('services.anthropic.model', 'Claude Sonnet') }}
                                </span>

                                <span class="hidden text-[10px] font-semibold text-slate-400 sm:inline">
                                    Chỉ dùng dữ liệu của giảng viên hiện tại
                                </span>
                            </div>
                        </div>
                    </div>

                    <div class="flex items-center gap-2">
                        @if ($currentConversation)
                            <form method="POST" action="{{ route('teacher.assistant.pin', $currentConversation) }}"
                                class="hidden sm:block">
                                @csrf
                                @method('PATCH')

                                <button type="submit"
                                    class="inline-flex h-8 items-center justify-center gap-1 rounded-[2px] border border-slate-200 bg-white px-3 text-[11px] font-bold text-slate-600 transition hover:bg-slate-50 dark:border-slate-800 dark:bg-slate-900 dark:text-slate-200 dark:hover:bg-slate-800">
                                    <span class="material-symbols-outlined text-[15px]">
                                        {{ $currentConversation->is_pinned ? 'keep_off' : 'keep' }}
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
                    <div id="assistant-message-wrap" class="mx-auto flex max-w-[820px] flex-col gap-5">
                        @forelse ($messages as $message)
                            @if ($message->role === 'user')
                                <div class="flex justify-end">
                                    <div
                                        class="max-w-[86%] rounded-[2px] bg-blue-700 px-4 py-3 text-[13px] leading-6 text-white shadow-sm">
                                        <div class="whitespace-pre-wrap">{{ $cleanAssistantText($message->content) }}
                                        </div>
                                    </div>
                                </div>
                            @else
                                <div class="group flex items-start justify-start gap-3">
                                    <div
                                        class="mt-1 flex h-8 w-8 shrink-0 items-center justify-center rounded-[2px] bg-blue-50 text-blue-700 dark:bg-blue-950/50 dark:text-blue-300">
                                        <span class="material-symbols-outlined text-[18px]">psychology</span>
                                    </div>

                                    <div
                                        class="max-w-[90%] rounded-[2px] border border-slate-200 bg-slate-50 px-4 py-3 text-[13px] leading-6 text-slate-700 shadow-sm dark:border-slate-800 dark:bg-slate-900 dark:text-slate-200">
                                        <div class="whitespace-pre-wrap">{!! $linkifyAssistantText($message->content) !!}</div>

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
                                <div class="mx-auto max-w-[720px] text-center">
                                    <div
                                        class="mx-auto flex h-16 w-16 items-center justify-center rounded-[2px] bg-blue-50 text-blue-700 dark:bg-blue-950/50 dark:text-blue-300">
                                        <span class="material-symbols-outlined text-[32px]">smart_toy</span>
                                    </div>

                                    <h1
                                        class="mt-4 text-[24px] font-extrabold tracking-tight text-slate-900 dark:text-slate-100 md:text-[30px]">
                                        Trợ lý AI giảng viên
                                    </h1>

                                    <p
                                        class="mx-auto mt-2 max-w-[520px] text-[13px] leading-6 text-slate-500 dark:text-slate-400">
                                        Hỏi về kỳ thi, mã đề, nhóm thi, bài chấm, cảnh báo tô đôi, bài cần kiểm tra và trạng
                                        thái công bố điểm.
                                    </p>

                                    <div class="mt-8 grid grid-cols-1 gap-3 md:grid-cols-2">
                                        @foreach (['Tôi còn bài nào cần kiểm tra?', 'Nhóm thi nào chưa công bố điểm?', 'Giải thích cảnh báo tô đôi', 'Tóm tắt các kỳ thi gần đây'] as $suggestion)
                                            <button type="button"
                                                class="assistant-suggestion rounded-[2px] border border-slate-200 bg-white px-4 py-3 text-left text-[12px] font-bold text-slate-700 shadow-sm transition hover:border-blue-200 hover:bg-blue-50 hover:text-blue-700 dark:border-slate-800 dark:bg-slate-900 dark:text-slate-200 dark:hover:border-blue-900 dark:hover:bg-blue-950/40 dark:hover:text-blue-300">
                                                <span
                                                    class="mb-1 block text-[10px] font-bold uppercase tracking-wide text-slate-400">
                                                    Gợi ý
                                                </span>
                                                {{ $suggestion }}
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
                    <div
                        class="mx-auto flex max-w-[820px] items-center gap-3 text-[11px] font-semibold text-slate-500 dark:text-slate-400">
                        <div
                            class="flex h-8 w-8 shrink-0 items-center justify-center rounded-[2px] bg-blue-50 text-blue-700 dark:bg-blue-950/50 dark:text-blue-300">
                            <span class="material-symbols-outlined text-[18px]">psychology</span>
                        </div>

                        <div
                            class="flex h-8 items-center gap-1 rounded-[2px] border border-slate-200 bg-slate-50 px-4 dark:border-slate-800 dark:bg-slate-900">
                            <span class="h-1.5 w-1.5 animate-bounce rounded-full bg-blue-500"></span>
                            <span
                                class="h-1.5 w-1.5 animate-bounce rounded-full bg-blue-500 [animation-delay:120ms]"></span>
                            <span
                                class="h-1.5 w-1.5 animate-bounce rounded-full bg-blue-500 [animation-delay:240ms]"></span>
                        </div>

                        <span>Trợ lý đang trả lời...</span>
                    </div>
                </div>

                <div
                    class="shrink-0 bg-gradient-to-t from-white via-white to-white/80 px-3 pb-4 pt-3 dark:from-slate-950 dark:via-slate-950 dark:to-slate-950/80 md:px-6">
                    <div class="mx-auto max-w-[820px]">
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
                                        {{ config('services.anthropic.model', 'Claude') }}
                                    </span>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </section>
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

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const messageBox = document.getElementById('assistant-messages');
            const messageWrap = document.getElementById('assistant-message-wrap');
            const form = document.getElementById('assistant-form');
            const input = document.getElementById('assistant-input');
            const sendBtn = document.getElementById('assistant-send');
            const typing = document.getElementById('assistant-typing');

            const mobileHistory = document.getElementById('assistant-mobile-history');
            const historyBackdrop = document.getElementById('assistant-history-backdrop');
            const openHistory = document.getElementById('assistant-open-history');
            const closeHistory = document.getElementById('assistant-close-history');

            const confirmModal = document.getElementById('assistant-confirm-modal');
            const confirmTitle = document.getElementById('assistant-confirm-title');
            const confirmMessage = document.getElementById('assistant-confirm-message');
            const confirmCancel = document.getElementById('assistant-confirm-cancel');
            const confirmSubmit = document.getElementById('assistant-confirm-submit');

            let conversationId = messageBox?.dataset?.conversationId || '';
            let targetConfirmForm = null;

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

        const setSending = (sending) => {
            if (!input || !sendBtn || !typing) {
                return;
            }

            input.disabled = sending;
            sendBtn.disabled = sending;
            typing.classList.toggle('hidden', !sending);
            scrollBottom();
        };

        const appendMessage = (role, text, usage = null) => {
            text = cleanText(text);
            removeEmptyState();

            const row = document.createElement('div');

            if (role === 'user') {
                row.className = 'flex justify-end';

                const bubble = document.createElement('div');
                bubble.className =
                    'max-w-[86%] rounded-[2px] bg-blue-700 px-4 py-3 text-[13px] leading-6 text-white shadow-sm';

                const content = document.createElement('div');
                content.className = 'whitespace-pre-wrap';
                content.textContent = text;

                bubble.appendChild(content);
                row.appendChild(bubble);
            } else {
                row.className = 'group flex items-start justify-start gap-3';

                const avatar = document.createElement('div');
                avatar.className =
                    'mt-1 flex h-8 w-8 shrink-0 items-center justify-center rounded-[2px] bg-blue-50 text-blue-700 dark:bg-blue-950/50 dark:text-blue-300';
                avatar.innerHTML = '<span class="material-symbols-outlined text-[18px]">psychology</span>';

                const bubble = document.createElement('div');
                bubble.className =
                    'max-w-[90%] rounded-[2px] border border-slate-200 bg-slate-50 px-4 py-3 text-[13px] leading-6 text-slate-700 shadow-sm dark:border-slate-800 dark:bg-slate-900 dark:text-slate-200';

                const content = document.createElement('div');
                content.className = 'whitespace-pre-wrap';
                content.innerHTML = linkifyInternalLinks(text);
                bubble.appendChild(content);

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

            appendMessage('user', clean);
            input.value = '';
            input.style.height = 'auto';
            setSending(true);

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
                    }),
                });

                const data = await response.json();

                if (data.conversation_id) {
                    conversationId = data.conversation_id;
                    messageBox.dataset.conversationId = data.conversation_id;
                    window.history.replaceState({}, '', `/teacher/assistant/${data.conversation_id}`);
                }

                appendMessage('assistant', data.reply || 'Trợ lý chưa có phản hồi.', data.usage ||
                null);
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
                    sendMessage(button.textContent.replace('Gợi ý', '').trim());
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

            scrollBottom();
        });
    </script>
@endsection
