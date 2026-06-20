@php
    $pinnedConversations = $pinnedConversations ?? collect();
    $recentConversations = $recentConversations ?? collect();
    $scope = $historyScope ?? 'assistant';
@endphp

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
                                <span class="material-symbols-outlined shrink-0 text-[15px]">push_pin</span>
                                <span class="truncate text-[11px] font-bold">
                                    {{ $item->title ?: 'Cuộc trò chuyện' }}
                                </span>
                            </div>

                            <div class="mt-0.5 pl-6 text-[8px] font-semibold text-slate-400">
                                {{ optional($item->last_message_at ?: $item->created_at)->format('d/m H:i') }}
                            </div>
                        </a>

                        <div class="flex shrink-0 items-center gap-0.5 opacity-0 transition group-hover:opacity-100">
                            <form method="POST" action="{{ route('teacher.assistant.pin', $item) }}">
                                @csrf
                                @method('PATCH')

                                <button type="submit"
                                    class="flex h-6 w-6 items-center justify-center rounded-[2px] text-slate-400 hover:bg-slate-100 hover:text-blue-700 dark:hover:bg-slate-900 dark:hover:text-blue-300"
                                    title="Bỏ ghim">
                                    <span class="material-symbols-outlined text-[15px]">keep_off</span>
                                </button>
                            </form>

                            <form id="assistant-delete-{{ $scope }}-{{ $item->id }}" method="POST"
                                action="{{ route('teacher.assistant.destroy', $item) }}">
                                @csrf
                                @method('DELETE')

                                <button type="button"
                                    data-confirm-form="assistant-delete-{{ $scope }}-{{ $item->id }}"
                                    data-confirm-title="Xóa cuộc trò chuyện?"
                                    data-confirm-message="Toàn bộ tin nhắn trong cuộc trò chuyện này sẽ bị xóa. Thao tác này không thể hoàn tác."
                                    class="flex h-6 w-6 items-center justify-center rounded-[2px] text-slate-400 hover:bg-red-50 hover:text-red-600 dark:hover:bg-red-950/40 dark:hover:text-red-300"
                                    title="Xóa">
                                    <span class="material-symbols-outlined text-[15px]">delete</span>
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
                                <span class="material-symbols-outlined shrink-0 text-[15px]">chat_bubble</span>
                                <span class="truncate text-[11px] font-bold">
                                    {{ $item->title ?: 'Cuộc trò chuyện' }}
                                </span>
                            </div>

                            <div class="mt-0.5 pl-6 text-[8px] font-semibold text-slate-400">
                                {{ optional($item->last_message_at ?: $item->created_at)->format('d/m H:i') }}
                            </div>
                        </a>

                        <div class="flex shrink-0 items-center gap-0.5 opacity-0 transition group-hover:opacity-100">
                            <form method="POST" action="{{ route('teacher.assistant.pin', $item) }}">
                                @csrf
                                @method('PATCH')

                                <button type="submit"
                                    class="flex h-6 w-6 items-center justify-center rounded-[2px] text-slate-400 hover:bg-slate-100 hover:text-blue-700 dark:hover:bg-slate-900 dark:hover:text-blue-300"
                                    title="Ghim">
                                    <span class="material-symbols-outlined text-[15px]">push_pin</span>
                                </button>
                            </form>

                            <form id="assistant-delete-{{ $scope }}-{{ $item->id }}" method="POST"
                                action="{{ route('teacher.assistant.destroy', $item) }}">
                                @csrf
                                @method('DELETE')

                                <button type="button"
                                    data-confirm-form="assistant-delete-{{ $scope }}-{{ $item->id }}"
                                    data-confirm-title="Xóa cuộc trò chuyện?"
                                    data-confirm-message="Toàn bộ tin nhắn trong cuộc trò chuyện này sẽ bị xóa. Thao tác này không thể hoàn tác."
                                    class="flex h-6 w-6 items-center justify-center rounded-[2px] text-slate-400 hover:bg-red-50 hover:text-red-600 dark:hover:bg-red-950/40 dark:hover:text-red-300"
                                    title="Xóa">
                                    <span class="material-symbols-outlined text-[15px]">delete</span>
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
