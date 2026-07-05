@php
    $pinnedConversations = $pinnedConversations ?? collect();
    $recentConversations = $recentConversations ?? collect();
    $scope = $historyScope ?? 'assistant';
@endphp

@if ($pinnedConversations->count() > 0)
    <div class="mb-4">
        <div
            class="mb-2 flex items-center gap-1.5 px-1 text-[9px] font-extrabold uppercase tracking-wide text-slate-400 dark:text-slate-500">
            <x-icon name="push_pin" class="text-[13px]" />
            Ghim
        </div>

        <div class="space-y-1">
            @foreach ($pinnedConversations as $item)
                <div
                    class="assistant-conversation-item group rounded-lg transition
                    {{ $currentConversation?->id === $item->id
                        ? 'border border-sky-100 bg-sky-50 text-sky-700 dark:border-sky-900 dark:bg-sky-950/50 dark:text-sky-300'
                        : 'border border-transparent text-slate-600 hover:border-slate-200 hover:bg-white dark:text-slate-300 dark:hover:border-slate-800 dark:hover:bg-slate-950' }}">
                    <div class="flex items-start gap-1 p-1">
                        <a href="{{ route('teacher.assistant.show', $item) }}"
                            class="min-w-0 flex-1 rounded-lg px-2 py-1.5">
                            <div class="flex items-center gap-2">
                                <x-icon name="push_pin" class="shrink-0 text-[15px]" />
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
                                    class="flex h-6 w-6 items-center justify-center rounded-lg text-slate-400 hover:bg-slate-100 hover:text-sky-700 dark:hover:bg-slate-900 dark:hover:text-sky-300"
                                    title="Bỏ ghim">
                                    <x-icon name="keep_off" class="text-[15px]" />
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

<div>
    <div
        class="mb-2 flex items-center gap-1.5 px-1 text-[9px] font-extrabold uppercase tracking-wide text-slate-400 dark:text-slate-500">
        <x-icon name="history" class="text-[13px]" />
        Gần đây
    </div>

    @if ($recentConversations->count() > 0)
        <div class="space-y-1">
            @foreach ($recentConversations as $item)
                <div
                    class="assistant-conversation-item group rounded-lg transition
                    {{ $currentConversation?->id === $item->id
                        ? 'border border-sky-100 bg-sky-50 text-sky-700 dark:border-sky-900 dark:bg-sky-950/50 dark:text-sky-300'
                        : 'border border-transparent text-slate-600 hover:border-slate-200 hover:bg-white dark:text-slate-300 dark:hover:border-slate-800 dark:hover:bg-slate-950' }}">
                    <div class="flex items-start gap-1 p-1">
                        <a href="{{ route('teacher.assistant.show', $item) }}"
                            class="min-w-0 flex-1 rounded-lg px-2 py-1.5">
                            <div class="flex items-center gap-2">
                                <x-icon name="chat_bubble" class="shrink-0 text-[15px]" />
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
                                    class="flex h-6 w-6 items-center justify-center rounded-lg text-slate-400 hover:bg-slate-100 hover:text-sky-700 dark:hover:bg-slate-900 dark:hover:text-sky-300"
                                    title="Ghim">
                                    <x-icon name="push_pin" class="text-[15px]" />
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
    @else
        <div
            class="rounded-lg border border-dashed border-slate-300 bg-white px-3 py-4 text-center text-[11px] font-semibold text-slate-500 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-400">
            Chưa có lịch sử chat.
        </div>
    @endif
</div>
