{{-- SHARED CHAT SCREEN

     Expects:
       $conversations  the user's chats, most recently active first
       $unreadCounts   [conversation id => unread count]
       $active         the open conversation, or null
       $recipients     everyone this user may start a chat with
       $inboxCourses   modules a chat may be tagged with

     Messages are rendered client-side from one payload shape
     (Message::toChatArray), because three things produce them: this page on
     load, sending, and polling. Rendering them in Blade as well would mean two
     bubble templates to keep in step.

     Conversation switching is a plain page load (?c=id). Only the open chat is
     live — that is the part that needs to be.
--}}
@php
    $me = Auth::user();

    $conversationPayload = $conversations->map(function ($c) use ($me, $unreadCounts, $active) {
        $latest = $c->latestMessage;

        return [
            'id'        => $c->id,
            'title'     => $c->titleFor($me),
            'subtitle'  => $c->subtitleFor($me),
            'initials'  => $c->initialsFor($me),
            'isGroup'   => $c->is_group,
            'course'    => $c->course?->code,
            'preview'   => $latest
                ? ($latest->sender_id === $me->id ? 'You: ' : ($c->is_group ? \App\Models\Conversation::shortName($latest->sender->name).': ' : ''))
                    .($latest->body !== '' ? Str::limit($latest->body, 44) : ($latest->attachment_name ?? 'Attachment'))
                : 'No messages yet',
            'hasFile'   => (bool) $latest?->attachment_path,
            'time'      => $latest?->created_at?->diffForHumans(null, true) ?? '',
            'unread'    => $unreadCounts[$c->id] ?? 0,
            'isActive'  => $active && $active->id === $c->id,
            'isPinned'  => $c->isPinnedFor($me),
            'isArchived'=> $c->isArchivedFor($me),
            // Built here rather than in JS so the ids stay signed by the
            // router and no URL is assembled by string concatenation.
            'pinUrl'     => route('chat.conversations.pin', $c),
            'archiveUrl' => route('chat.conversations.archive', $c),
            'deleteUrl'  => route('chat.conversations.destroy', $c),
            'leaveUrl'   => route('chat.conversations.leave', $c),
            // Searching a chat list means searching names, not message bodies.
            'haystack'  => mb_strtolower($c->titleFor($me).' '.$c->subtitleFor($me).' '.($c->course?->code ?? '')),
        ];
    })->values();

    $messagePayload = $active
        ? $active->messages->map(fn ($m) => $m->toChatArray($me))->values()
        : collect();

    $recipientPayload = $recipients->map(fn ($r) => [
        'id'       => $r->id,
        'name'     => $r->name,
        'email'    => $r->email,
        'role'     => ucfirst($r->role),
        'initials' => mb_strtoupper(mb_substr($r->name, 0, 2)),
    ])->values();
@endphp

<div x-data="novaChat({
        conversations: {{ \Illuminate\Support\Js::from($conversationPayload) }},
        messages: {{ \Illuminate\Support\Js::from($messagePayload) }},
        recipients: {{ \Illuminate\Support\Js::from($recipientPayload) }},
        activeId: {{ $active?->id ?? 'null' }},
        showNew: {{ $errors->any() ? 'true' : 'false' }},
        showArchived: {{ $active && $active->isArchivedFor($me) ? 'true' : 'false' }},
        endpoints: {
            send:  '{{ $active ? route('chat.messages.store', $active) : '' }}',
            poll:  '{{ $active ? route('chat.messages.poll', $active) : '' }}',
            edit:  '{{ url('/chat/messages') }}',
        },
     })"
     x-init="init()"
     @confirm-chat-action="pending = $event.detail"
     class="flex rounded-2xl bg-white shadow-sm overflow-hidden"
     style="height: calc(100vh - 11rem); min-height: 32rem;">

    {{-- ================= LEFT: CONVERSATION LIST =================
         Hidden on phones while a chat is open, so the two panes behave like
         the two screens of a messaging app rather than being squeezed side by
         side into 150px each. Which pane shows is decided here, in Blade, not
         in Alpine: opening a chat is a page load anyway, and this way the
         right pane is correct before Alpine has booted. --}}
    <div class="{{ $active ? 'hidden md:flex' : 'flex' }} flex-col w-full md:w-80 border-r border-[var(--line)] flex-shrink-0 bg-white">

        <div class="flex items-center justify-between gap-2 px-4 py-4 border-b border-[var(--line)]">
            <span class="text-sm font-semibold text-slate-900" x-text="showArchived ? 'Archived' : 'Chats'"></span>
            <button type="button" @click="openNew()"
                    class="rounded-lg bg-[var(--brand)] text-white text-xs font-medium px-3 py-1.5 hover:bg-[var(--brand-hover)] transition-colors">
                + New
            </button>
        </div>

        {{-- Archived is a tab on the same list, not a separate screen. It only
             appears once there is something in it, so an untouched inbox is
             not cluttered by an empty one. --}}
        <div class="flex border-b border-[var(--line)] text-xs" x-show="archivedCount > 0 || showArchived">
            <button type="button" @click="showArchived = false"
                    :class="!showArchived ? 'font-medium text-[var(--brand)] bg-[var(--surface)]' : 'text-slate-500 hover:bg-[var(--surface)]'"
                    class="flex-1 py-2.5 border-r border-[var(--line)] transition-colors">
                {{ __('Chats') }}
            </button>
            <button type="button" @click="showArchived = true"
                    :class="showArchived ? 'font-medium text-[var(--brand)] bg-[var(--surface)]' : 'text-slate-500 hover:bg-[var(--surface)]'"
                    class="flex-1 py-2.5 transition-colors">
                {{ __('Archived') }}
                <span x-show="archivedCount" x-text="archivedCount"
                      class="ml-1 inline-flex items-center justify-center min-w-[16px] h-4 px-1 rounded-full
                             bg-slate-400 text-white text-[9px] font-bold"></span>
            </button>
        </div>

        <div class="px-3 py-2.5 border-b border-[var(--line)]">
            <div class="relative">
                <svg class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                </svg>
                <input type="search" x-model="search" placeholder="{{ __('Search chats...') }}"
                       class="w-full rounded-lg bg-[var(--surface)] border border-[var(--line)] pl-9 pr-3 py-2 text-xs text-slate-900
                              placeholder:text-slate-400 outline-none focus:ring-2 focus:ring-[var(--brand)] focus:bg-white transition-all">
            </div>
        </div>

        <ul class="flex-1 overflow-y-auto divide-y divide-[var(--surface)]">

            <template x-if="filteredConversations.length === 0">
                <li class="px-4 py-10 text-sm text-slate-400 text-center">
                    <span x-show="search">{{ __('No chats match') }} "<span x-text="search"></span>".</span>
                    <span x-show="!search && showArchived">{{ __('Nothing archived.') }}</span>
                    <span x-show="!search && !showArchived">{{ __('No chats yet. Start one with') }} <span class="font-medium text-[var(--brand)]">+ {{ __('New') }}</span>.</span>
                </li>
            </template>

            <template x-for="c in filteredConversations" :key="c.id">
                {{-- The row is a flex container rather than one big <a>: a form
                     cannot live inside a link, and the menu needs three. --}}
                <li class="relative flex items-stretch group/row transition-colors"
                    :class="c.isActive ? 'bg-[var(--surface)]' : 'hover:bg-[#F2F5F9]'">

                    <a :href="'?c=' + c.id" class="flex items-center gap-3 pl-4 pr-1 py-3 min-w-0 flex-1">

                        <div class="w-10 h-10 rounded-full flex items-center justify-center text-xs font-bold flex-shrink-0"
                             :class="c.isGroup ? 'bg-[var(--brand)] text-white' : 'bg-[var(--accent)] text-[var(--ink)]'">
                            <template x-if="c.isGroup">
                                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                          d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />
                                </svg>
                            </template>
                            <span x-show="!c.isGroup" x-text="c.initials"></span>
                        </div>

                        <div class="min-w-0 flex-1">
                            <div class="flex justify-between items-baseline gap-2">
                                <span class="text-sm truncate flex items-center gap-1 min-w-0"
                                      :class="c.unread ? 'font-semibold text-slate-900' : 'font-medium text-slate-700'">
                                    <svg x-show="c.isPinned" class="w-3 h-3 flex-shrink-0 text-[var(--accent)]" fill="currentColor" viewBox="0 0 20 20">
                                        <path d="M9.5 1.5a1 1 0 011 0l.5.3 3.2 3.2.3.5a1 1 0 010 1l-2.4 2.4 1.6 4.8a1 1 0 01-1.6 1.1L9 12.2l-3.5 3.5a1 1 0 01-1.4-1.4L7.6 10.8 4.2 8.4a1 1 0 01.1-1.7l4.8-1.6L9.5 1.5z" />
                                    </svg>
                                    <span class="truncate" x-text="c.title"></span>
                                </span>
                                <span class="text-[10px] text-slate-400 flex-shrink-0" x-text="c.time"></span>
                            </div>
                            <div class="flex justify-between items-center gap-2 mt-0.5">
                                <p class="text-xs truncate flex items-center gap-1"
                                   :class="c.unread ? 'text-slate-700 font-medium' : 'text-slate-400'">
                                    <svg x-show="c.hasFile" class="w-3 h-3 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                              d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13" />
                                    </svg>
                                    <span class="truncate" x-text="c.preview"></span>
                                </p>
                                <span x-show="c.unread"
                                      x-text="c.unread"
                                      class="flex-shrink-0 inline-flex items-center justify-center min-w-[18px] h-[18px] px-1
                                             rounded-full bg-[var(--brand)] text-white text-[10px] font-bold"></span>
                            </div>
                            <span x-show="c.course" x-text="c.course"
                                  class="inline-block mt-1 text-[10px] font-medium text-[var(--brand)] bg-[var(--surface)] border border-[var(--line)] rounded-full px-2 py-0.5"></span>
                        </div>
                    </a>

                    {{-- PER-CHAT MENU --}}
                    <div x-data="{ open: false }" @click.outside="open = false" class="relative flex items-start pt-3 pr-2">

                        <button type="button" @click="open = !open"
                                :aria-expanded="open"
                                :aria-label="'Options for ' + c.title"
                                class="rounded-lg p-1.5 text-slate-400 hover:bg-white hover:text-[var(--brand)] transition-all
                                       opacity-0 group-hover/row:opacity-100 focus:opacity-100"
                                :class="open ? 'opacity-100 bg-white text-[var(--brand)]' : ''">
                            <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20">
                                <path d="M6 10a2 2 0 11-4 0 2 2 0 014 0zM12 10a2 2 0 11-4 0 2 2 0 014 0zM18 10a2 2 0 11-4 0 2 2 0 014 0z" />
                            </svg>
                        </button>

                        <div x-show="open" x-cloak style="display:none"
                             @keydown.escape.window="open = false"
                             class="absolute right-2 top-10 z-30 w-44 rounded-xl bg-white border border-[var(--line)] shadow-lg overflow-hidden py-1">

                            <form method="POST" :action="c.pinUrl">
                                @csrf
                                <button type="submit"
                                        class="w-full flex items-center gap-2.5 px-3 py-2 text-xs text-slate-700 hover:bg-[var(--surface)] transition-colors text-left">
                                    <svg class="w-3.5 h-3.5 text-slate-400 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                        <path d="M9.5 1.5a1 1 0 011 0l.5.3 3.2 3.2.3.5a1 1 0 010 1l-2.4 2.4 1.6 4.8a1 1 0 01-1.6 1.1L9 12.2l-3.5 3.5a1 1 0 01-1.4-1.4L7.6 10.8 4.2 8.4a1 1 0 01.1-1.7l4.8-1.6L9.5 1.5z" />
                                    </svg>
                                    <span x-text="c.isPinned ? 'Unpin chat' : 'Pin chat'"></span>
                                </button>
                            </form>

                            <form method="POST" :action="c.archiveUrl">
                                @csrf
                                <button type="submit"
                                        class="w-full flex items-center gap-2.5 px-3 py-2 text-xs text-slate-700 hover:bg-[var(--surface)] transition-colors text-left">
                                    <svg class="w-3.5 h-3.5 text-slate-400 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                              d="M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4" />
                                    </svg>
                                    <span x-text="c.isArchived ? 'Unarchive' : 'Archive chat'"></span>
                                </button>
                            </form>

                            <div class="border-t border-[var(--surface)] my-1"></div>

                            {{-- Both open the confirmation below rather than
                                 submitting: a blocked confirm() returns false
                                 and the form silently never posts. --}}
                            <button type="button" @click="open = false; $dispatch('confirm-chat-action', { chat: c, kind: 'delete' })"
                                    class="w-full flex items-center gap-2.5 px-3 py-2 text-xs text-rose-600 hover:bg-rose-50 transition-colors text-left">
                                <svg class="w-3.5 h-3.5 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                          d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                </svg>
                                {{ __('Delete chat') }}
                            </button>

                            {{-- Only groups: leaving a direct chat is just
                                 deleting it, and the endpoint rejects it. --}}
                            <button type="button" x-show="c.isGroup"
                                    @click="open = false; $dispatch('confirm-chat-action', { chat: c, kind: 'leave' })"
                                    class="w-full flex items-center gap-2.5 px-3 py-2 text-xs text-rose-600 hover:bg-rose-50 transition-colors text-left">
                                <svg class="w-3.5 h-3.5 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                          d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                                </svg>
                                {{ __('Leave group') }}
                            </button>

                        </div>
                    </div>

                </li>
            </template>

        </ul>

    </div>

    {{-- ================= RIGHT: THE OPEN CHAT ================= --}}
    <div class="{{ $active ? 'flex' : 'hidden md:flex' }} flex-1 flex-col min-w-0 bg-[#F2F5F9]">

        @if($active)

            {{-- The whole panel is the drop target, not a small zone: in a chat
                 you drop a file "into the conversation". --}}
            <div class="flex flex-col h-full relative"
                 @dragover.prevent="dragging = true"
                 @dragleave.prevent="onDragLeave($event)"
                 @drop.prevent="dragging = false; pickFile($event.dataTransfer.files)">

                {{-- DROP OVERLAY --}}
                <div x-show="dragging" x-cloak style="display:none"
                     class="absolute inset-0 z-20 m-3 rounded-2xl border-2 border-dashed border-[var(--brand)]
                            bg-[var(--surface)]/95 flex flex-col items-center justify-center gap-2 pointer-events-none">
                    <svg class="w-8 h-8 text-[var(--brand)]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12" />
                    </svg>
                    <p class="text-sm font-semibold text-[var(--brand)]">{{ __('Drop to attach') }}</p>
                    <p class="text-xs text-slate-500">{{ __('Documents and images · up to 10 MB') }}</p>
                </div>

                {{-- HEADER --}}
                <div class="px-4 sm:px-6 py-3 bg-white border-b border-[var(--line)] flex items-center gap-3 flex-shrink-0">

                    <a href="?" class="md:hidden rounded-lg p-1.5 text-slate-500 hover:bg-[var(--surface)] transition-colors flex-shrink-0">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
                        </svg>
                    </a>

                    <div class="w-9 h-9 rounded-full flex items-center justify-center text-xs font-bold flex-shrink-0
                        {{ $active->is_group ? 'bg-[var(--brand)] text-white' : 'bg-[var(--accent)] text-[var(--ink)]' }}">
                        @if($active->is_group)
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                      d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />
                            </svg>
                        @else
                            {{ $active->initialsFor($me) }}
                        @endif
                    </div>

                    <div class="min-w-0 flex-1">
                        <p class="text-sm font-semibold text-slate-900 truncate">{{ $active->titleFor($me) }}</p>
                        <p class="text-xs text-slate-400 truncate">
                            {{ $active->subtitleFor($me) }}
                            @if($active->course) · {{ $active->course->code }} @endif
                        </p>
                    </div>

                    @if($active->is_group)
                        <span class="hidden sm:inline-flex text-[11px] font-medium text-[var(--brand)] bg-[var(--surface)] border border-[var(--line)] rounded-full px-2.5 py-0.5 flex-shrink-0">
                            {{ $active->participants->count() }} members
                        </span>
                    @endif

                </div>

                {{-- MESSAGES --}}
                <div x-ref="scroll" class="flex-1 overflow-y-auto px-3 sm:px-6 py-5 space-y-1">

                    <template x-if="messages.length === 0">
                        <div class="h-full flex flex-col items-center justify-center gap-2 text-center">
                            <p class="text-sm font-medium text-slate-500">{{ __('No messages yet') }}</p>
                            <p class="text-xs text-slate-400">{{ __('Say hello, or drop a file anywhere here.') }}</p>
                        </div>
                    </template>

                    <template x-for="(m, i) in messages" :key="m.id">
                        <div>
                            {{-- DAY SEPARATOR --}}
                            <template x-if="i === 0 || messages[i - 1].day !== m.day">
                                <div class="flex justify-center my-4">
                                    <span class="text-[10px] font-medium text-slate-500 bg-white border border-[var(--line)] rounded-full px-3 py-1"
                                          x-text="m.day"></span>
                                </div>
                            </template>

                            <div class="flex gap-2 mb-1" :class="m.isOwn ? 'justify-end' : 'justify-start'">

                                {{-- Avatar only on the first of a run, like a messaging app --}}
                                <div class="w-7 flex-shrink-0 self-end" x-show="!m.isOwn">
                                    <div x-show="i === 0 || messages[i - 1].senderId !== m.senderId || messages[i - 1].day !== m.day"
                                         class="w-7 h-7 rounded-full bg-[var(--accent)] text-[var(--ink)] flex items-center justify-center text-[10px] font-bold"
                                         x-text="m.senderInitials"></div>
                                </div>

                                <div class="max-w-[85%] sm:max-w-md min-w-0 group">

                                    {{-- Sender name: groups only, first of a run --}}
                                    <p x-show="!m.isOwn && {{ $active->is_group ? 'true' : 'false' }}
                                               && (i === 0 || messages[i - 1].senderId !== m.senderId || messages[i - 1].day !== m.day)"
                                       class="text-[11px] font-semibold text-[var(--brand)] mb-0.5 px-1" x-text="m.senderName"></p>

                                    {{-- BUBBLE --}}
                                    <div x-show="editingId !== m.id"
                                         class="rounded-2xl px-3 py-2 text-sm leading-relaxed shadow-sm break-words"
                                         :class="m.isOwn
                                            ? 'bg-[var(--brand)] text-white rounded-br-sm'
                                            : 'bg-white text-slate-800 rounded-bl-sm'">

                                        {{-- IMAGE ATTACHMENT --}}
                                        <template x-if="m.attachment && m.attachment.isImage">
                                            <a :href="m.attachment.url" target="_blank" rel="noopener" class="block mb-1.5">
                                                <img :src="m.attachment.url" :alt="m.attachment.name"
                                                     class="rounded-lg max-h-64 w-auto">
                                            </a>
                                        </template>

                                        {{-- FILE ATTACHMENT --}}
                                        <template x-if="m.attachment && !m.attachment.isImage">
                                            <a :href="m.attachment.url" download
                                               class="flex items-center gap-2.5 mb-1.5 rounded-lg px-2.5 py-2 transition-colors"
                                               :class="m.isOwn ? 'bg-white/10 hover:bg-white/20' : 'bg-[var(--surface)] hover:bg-[var(--line)]'">
                                                <svg class="w-5 h-5 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                          d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z" />
                                                </svg>
                                                <span class="min-w-0">
                                                    <span class="block text-xs font-medium truncate" x-text="m.attachment.name"></span>
                                                    <span class="block text-[10px] opacity-70"
                                                          x-text="(m.attachment.format || 'FILE') + ' · Download'"></span>
                                                </span>
                                            </a>
                                        </template>

                                        <p x-show="m.body" x-text="m.body" class="whitespace-pre-wrap"></p>

                                        <span class="block text-[10px] mt-0.5 text-right"
                                              :class="m.isOwn ? 'text-white/50' : 'text-slate-400'"
                                              x-text="m.time"></span>
                                    </div>

                                    {{-- EDIT --}}
                                    <div x-show="editingId === m.id" x-cloak style="display:none">
                                        <textarea x-model="editBody" rows="2"
                                                  class="w-full rounded-xl bg-white border border-[var(--brand)] px-3 py-2 text-sm text-slate-900
                                                         outline-none focus:ring-2 focus:ring-[var(--brand)] resize-none"></textarea>
                                        <div class="flex justify-end gap-2 mt-1.5">
                                            <button type="button" @click="cancelEdit()"
                                                    class="text-xs font-medium text-slate-500 border border-[var(--line)] bg-white rounded-lg px-3 py-1 hover:bg-[var(--surface)] transition-colors">
                                                {{ __('Cancel') }}
                                            </button>
                                            <button type="button" @click="saveEdit(m)"
                                                    class="text-xs font-medium text-white bg-[var(--brand)] rounded-lg px-3 py-1 hover:bg-[var(--brand-hover)] transition-colors">
                                                {{ __('Save') }}
                                            </button>
                                        </div>
                                    </div>

                                    {{-- OWN MESSAGE ACTIONS --}}
                                    <div x-show="m.isOwn && editingId !== m.id && deletingId !== m.id"
                                         class="flex justify-end gap-1 mt-0.5 opacity-0 group-hover:opacity-100 focus-within:opacity-100 transition-opacity">
                                        <button type="button" x-show="m.body" @click="startEdit(m)"
                                                class="text-[10px] font-medium text-slate-400 hover:text-[var(--brand)] px-1.5 py-0.5 rounded hover:bg-white transition-colors">
                                            {{ __('Edit') }}
                                        </button>
                                        <button type="button" @click="deletingId = m.id; editingId = null"
                                                class="text-[10px] font-medium text-slate-400 hover:text-rose-600 px-1.5 py-0.5 rounded hover:bg-rose-50 transition-colors">
                                            {{ __('Delete') }}
                                        </button>
                                    </div>

                                    {{-- DELETE CONFIRM — in-page, never window.confirm --}}
                                    <div x-show="deletingId === m.id" x-cloak style="display:none"
                                         class="mt-1.5 rounded-xl bg-rose-50 border border-rose-200 px-3 py-2">
                                        <p class="text-xs font-medium text-rose-700 mb-2">{{ __('Delete this message?') }}</p>
                                        <div class="flex gap-2">
                                            <button type="button" @click="deletingId = null"
                                                    class="text-xs font-medium text-slate-600 border border-[var(--line)] bg-white rounded-lg px-2.5 py-1 hover:bg-[var(--surface)] transition-colors">
                                                {{ __('Cancel') }}
                                            </button>
                                            <button type="button" @click="doDelete(m)"
                                                    class="text-xs font-medium text-white bg-rose-600 rounded-lg px-2.5 py-1 hover:bg-rose-700 transition-colors">
                                                {{ __('Yes, delete') }}
                                            </button>
                                        </div>
                                    </div>

                                </div>
                            </div>
                        </div>
                    </template>

                </div>

                {{-- COMPOSER --}}
                <div class="bg-white border-t border-[var(--line)] px-3 sm:px-4 py-3 flex-shrink-0">

                    <p x-show="error" x-cloak style="display:none" x-text="error"
                       class="mb-2 text-xs font-medium text-rose-600 bg-rose-50 border border-rose-200 rounded-lg px-3 py-1.5"></p>

                    {{-- ATTACHED FILE CHIP --}}
                    <div x-show="fileName" x-cloak style="display:none"
                         class="mb-2 inline-flex items-center gap-2 rounded-lg bg-[var(--surface)] border border-[var(--line)] px-3 py-1.5 max-w-full">
                        <svg class="w-4 h-4 text-[var(--brand)] flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13" />
                        </svg>
                        <span class="text-xs font-medium text-slate-800 truncate" x-text="fileName"></span>
                        <span class="text-[10px] text-slate-400 flex-shrink-0" x-text="fileSize"></span>
                        <button type="button" @click="clearFile()"
                                class="text-slate-400 hover:text-rose-600 transition-colors leading-none text-sm flex-shrink-0">&times;</button>
                    </div>

                    <div class="flex items-end gap-2">

                        <input type="file" x-ref="file" class="sr-only"
                               accept=".pdf,.doc,.docx,.ppt,.pptx,.xls,.xlsx,.txt,.csv,.zip,.png,.jpg,.jpeg,.gif,.webp"
                               @change="pickFile($event.target.files)">

                        <button type="button" @click="$refs.file.click()" title="{{ __('Attach a file') }}"
                                class="rounded-full p-2.5 text-slate-500 hover:bg-[var(--surface)] hover:text-[var(--brand)] transition-colors flex-shrink-0">
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                      d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13" />
                            </svg>
                        </button>

                        {{-- Enter sends; Shift+Enter falls through to the
                             browser's own newline, so the cursor position is
                             respected rather than always appending at the end. --}}
                        <textarea x-ref="draft" x-model="draft" rows="1"
                                  @keydown.enter="if (! $event.shiftKey) { $event.preventDefault(); send(); }"
                                  @input="autoGrow()"
                                  placeholder="{{ __('Type a message...') }}"
                                  class="flex-1 min-w-0 rounded-2xl bg-[var(--surface)] border border-[var(--line)] px-4 py-2.5 text-sm text-slate-900
                                         placeholder:text-slate-400 resize-none outline-none focus:ring-2 focus:ring-[var(--brand)]
                                         focus:bg-white transition-all max-h-32"></textarea>

                        <button type="button" @click="send()"
                                :disabled="sending || (!draft.trim() && !fileName)"
                                :class="(sending || (!draft.trim() && !fileName))
                                    ? 'bg-slate-300 cursor-not-allowed'
                                    : 'bg-[var(--brand)] hover:bg-[var(--brand-hover)]'"
                                class="rounded-full p-2.5 text-white transition-colors flex-shrink-0">
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8" />
                            </svg>
                        </button>

                    </div>
                </div>

            </div>

        @else

            {{-- EMPTY STATE --}}
            <div class="flex-1 flex flex-col items-center justify-center gap-3 px-6 text-center">
                <div class="w-14 h-14 rounded-2xl bg-[var(--surface)] border border-[var(--line)] flex items-center justify-center">
                    <svg class="w-7 h-7 text-[var(--brand)]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z" />
                    </svg>
                </div>
                <p class="text-sm font-medium text-slate-600">{{ __('Pick a chat to start reading') }}</p>
                <p class="text-xs text-slate-400">
                    {{ __('or') }} <button type="button" @click="openNew()" class="text-[var(--brand)] font-medium hover:underline">{{ __('start a new one') }}</button>
                </p>
            </div>

        @endif

    </div>

    {{-- ================= CONFIRMATION =================
         One modal for both destructive actions, because they differ only in
         their wording and their endpoint. An in-page modal, never
         window.confirm: a blocked dialog returns false and the form then
         silently never submits, which is exactly how the admin delete buttons
         came to look dead.

         `method` differs too — delete is a DELETE, leaving is a POST — so the
         spoof field is rendered conditionally rather than always. --}}
    <div x-show="pending" x-cloak style="display:none"
         @keydown.escape.window="pending = null"
         @click.self="pending = null"
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50">

        <div class="w-full max-w-sm rounded-2xl bg-white shadow-xl overflow-hidden">

            <div class="px-6 pt-5 pb-4">

                <h2 class="text-base font-semibold text-slate-900 mb-2">
                    <span x-text="pending?.kind === 'leave' ? 'Leave' : 'Delete'"></span>
                    &ldquo;<span x-text="pending?.chat?.title"></span>&rdquo;?
                </h2>

                <p x-show="pending?.kind === 'delete'" class="text-xs text-slate-500 leading-relaxed">
                    {{ __('This clears the conversation from your list only.') }}
                    <span x-show="pending?.chat?.isGroup">{{ __('The group carries on and you stay in it, and it will come back if anyone sends a new message.') }}</span>
                    <span x-show="! pending?.chat?.isGroup">{{ __('The other person keeps their copy, and it will come back if anyone sends a new message.') }}</span>
                </p>

                <p x-show="pending?.kind === 'leave'" class="text-xs text-slate-500 leading-relaxed">
                    {{ __("You will stop receiving this group's messages. What you have already sent stays in it for everyone else.") }}
                    <span class="font-medium text-rose-600">
                        {{ __('Nobody can add you back, so this cannot be undone.') }}
                    </span>
                </p>

            </div>

            <div class="border-t border-[var(--line)] px-6 py-3 flex justify-end items-center gap-2 bg-[#F2F5F9]">
                <button type="button" @click="pending = null"
                        class="text-xs font-medium text-slate-600 border border-[var(--line)] bg-white rounded-lg px-3 py-1.5 hover:bg-[var(--surface)] transition-colors">
                    {{ __('Cancel') }}
                </button>
                <form method="POST"
                      :action="pending?.kind === 'leave' ? pending?.chat?.leaveUrl : pending?.chat?.deleteUrl">
                    @csrf
                    <template x-if="pending?.kind === 'delete'">
                        <input type="hidden" name="_method" value="DELETE">
                    </template>
                    <button type="submit"
                            x-text="pending?.kind === 'leave' ? 'Leave group' : 'Delete chat'"
                            class="text-xs font-medium text-white bg-rose-600 rounded-lg px-3 py-1.5 hover:bg-rose-700 transition-colors">
                    </button>
                </form>
            </div>

        </div>
    </div>

    {{-- ================= NEW CHAT MODAL ================= --}}
    <div x-show="showNew" x-cloak style="display:none"
         @keydown.escape.window="showNew = false"
         @click.self="showNew = false"
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50">

        <div class="w-full max-w-lg rounded-2xl bg-white shadow-xl overflow-hidden flex flex-col max-h-[90vh]">

            <div class="px-6 py-4 border-b border-[var(--line)] flex items-center justify-between flex-shrink-0">
                <h2 class="text-base font-semibold text-slate-900">{{ __('New chat') }}</h2>
                <button type="button" @click="showNew = false"
                        class="rounded-lg p-1.5 text-slate-400 hover:bg-[var(--surface)] hover:text-slate-700 transition-colors">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <form method="POST" action="{{ route('chat.conversations.store') }}" class="flex flex-col min-h-0">
                @csrf
                <input type="hidden" name="type" :value="newType">

                {{-- DIRECT / GROUP --}}
                <div class="px-6 pt-4 flex-shrink-0">
                    <div class="flex rounded-lg border border-[var(--line)] overflow-hidden text-xs">
                        <button type="button" @click="setType('direct')"
                                :class="newType === 'direct' ? 'bg-[var(--brand)] text-white font-medium' : 'text-slate-600 hover:bg-[var(--surface)]'"
                                class="flex-1 py-2 border-r border-[var(--line)] transition-colors">
                            {{ __('Direct message') }}
                        </button>
                        <button type="button" @click="setType('group')"
                                :class="newType === 'group' ? 'bg-[var(--brand)] text-white font-medium' : 'text-slate-600 hover:bg-[var(--surface)]'"
                                class="flex-1 py-2 transition-colors">
                            {{ __('Group chat') }}
                        </button>
                    </div>
                </div>

                @if($errors->any())
                    <div class="mx-6 mt-3 rounded-lg bg-rose-50 border border-rose-200 px-3 py-2 flex-shrink-0">
                        @foreach($errors->all() as $error)
                            <p class="text-xs text-rose-700">{{ $error }}</p>
                        @endforeach
                    </div>
                @endif

                <div class="px-6 py-4 space-y-4 overflow-y-auto min-h-0">

                    {{-- GROUP NAME --}}
                    <div x-show="newType === 'group'" x-cloak style="display:none">
                        <label class="block text-xs font-semibold text-slate-500 uppercase tracking-widest mb-1.5">{{ __('Group name') }}</label>
                        <input type="text" name="name" x-model="newName" maxlength="80"
                               placeholder="{{ __('e.g. AGR101 Study Group') }}"
                               class="w-full rounded-lg bg-[var(--surface)] border border-[var(--line)] px-3 py-2 text-sm text-slate-900
                                      placeholder:text-slate-400 outline-none focus:ring-2 focus:ring-[var(--brand)] focus:bg-white transition-all">
                    </div>

                    {{-- MODULE TAG --}}
                    <div>
                        <label class="block text-xs font-semibold text-slate-500 uppercase tracking-widest mb-1.5">{{ __('Module (optional)') }}</label>
                        <select name="course_id"
                                class="w-full rounded-lg bg-[var(--surface)] border border-[var(--line)] px-3 py-2 text-sm text-slate-600
                                       outline-none focus:ring-2 focus:ring-[var(--brand)] focus:bg-white transition-all">
                            <option value="">{{ __('No module') }}</option>
                            @foreach($inboxCourses ?? [] as $course)
                                <option value="{{ $course->id }}">{{ $course->code }} — {{ $course->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    {{-- PEOPLE --}}
                    <div>
                        <label class="block text-xs font-semibold text-slate-500 uppercase tracking-widest mb-1.5">
                            <span x-show="newType === 'direct'">{{ __('Who') }}</span>
                            <span x-show="newType === 'group'">{{ __('Members') }} (<span x-text="picked.length"></span> {{ __('selected') }})</span>
                        </label>

                        <input type="search" x-model="recipientSearch" placeholder="{{ __('Search by name or email...') }}"
                               class="w-full mb-2 rounded-lg bg-[var(--surface)] border border-[var(--line)] px-3 py-2 text-sm text-slate-900
                                      placeholder:text-slate-400 outline-none focus:ring-2 focus:ring-[var(--brand)] focus:bg-white transition-all">

                        {{-- One field either way; the name changes with the mode --}}
                        <template x-for="id in picked" :key="'f' + id">
                            <input type="hidden" :name="newType === 'group' ? 'participants[]' : 'recipient_id'" :value="id">
                        </template>

                        <ul class="rounded-lg border border-[var(--line)] divide-y divide-[var(--surface)] max-h-56 overflow-y-auto">

                            <template x-if="filteredRecipients.length === 0">
                                <li class="px-4 py-6 text-xs text-slate-400 text-center">
                                    <span x-show="recipients.length === 0">{{ __('You have no one to message yet.') }}</span>
                                    <span x-show="recipients.length > 0">{{ __('No one matches that search.') }}</span>
                                </li>
                            </template>

                            <template x-for="r in filteredRecipients" :key="r.id">
                                <li>
                                    <button type="button" @click="togglePick(r.id)"
                                            class="w-full flex items-center gap-3 px-3 py-2.5 text-left transition-colors"
                                            :class="picked.includes(r.id) ? 'bg-[var(--surface)]' : 'hover:bg-[#F2F5F9]'">
                                        <div class="w-8 h-8 rounded-full bg-[var(--accent)] text-[var(--ink)] flex items-center justify-center text-[10px] font-bold flex-shrink-0"
                                             x-text="r.initials"></div>
                                        <div class="min-w-0 flex-1">
                                            <p class="text-sm font-medium text-slate-900 truncate" x-text="r.name"></p>
                                            {{-- The address under the name: two students can share a
                                                 name, and the person picking needs to see which one
                                                 they matched. --}}
                                            <p class="text-xs text-slate-400 truncate">
                                                <span x-text="r.role"></span> · <span x-text="r.email"></span>
                                            </p>
                                        </div>
                                        <svg x-show="picked.includes(r.id)" class="w-5 h-5 text-[var(--brand)] flex-shrink-0"
                                             fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                                        </svg>
                                    </button>
                                </li>
                            </template>

                        </ul>
                    </div>

                </div>

                <div class="border-t border-[var(--line)] px-6 py-3 flex justify-between items-center flex-shrink-0 bg-[#F2F5F9]">
                    <button type="button" @click="showNew = false"
                            class="text-xs font-medium text-slate-500 hover:text-slate-700 transition-colors">
                        {{ __('Cancel') }}
                    </button>
                    <button type="submit" :disabled="!canStart"
                            :class="canStart ? 'bg-[var(--brand)] hover:bg-[var(--brand-hover)]' : 'bg-slate-300 cursor-not-allowed'"
                            class="rounded-lg text-white text-sm font-medium px-5 py-2 transition-colors">
                        <span x-show="newType === 'direct'">{{ __('Start chat') }}</span>
                        <span x-show="newType === 'group'">{{ __('Create group') }}</span>
                    </button>
                </div>

            </form>

        </div>
    </div>

</div>

<script>
    function novaChat(config) {
        return {
            conversations: config.conversations,
            messages: config.messages,
            recipients: config.recipients,
            activeId: config.activeId,
            endpoints: config.endpoints,

            search: '',
            showArchived: config.showArchived,
            // { chat, kind: 'delete' | 'leave' } — see the confirmation modal.
            pending: null,
            draft: '',
            file: null,
            fileName: '',
            fileSize: '',
            dragging: false,
            sending: false,
            error: '',
            editingId: null,
            editBody: '',
            deletingId: null,

            // Reopened automatically when the server bounced a new chat back
            // with validation errors, so the choices are not lost silently.
            showNew: config.showNew,
            newType: 'direct',
            newName: '',
            picked: [],
            recipientSearch: '',

            init() {
                this.$nextTick(() => this.scrollToBottom());

                // No websockets here, so the open chat asks for anything new
                // every few seconds. Only the open one — the list is a page load.
                if (this.activeId) {
                    setInterval(() => this.poll(), 6000);
                }
            },

            /* ---------------- conversation list ---------------- */

            get filteredConversations() {
                const q = this.search.trim().toLowerCase();

                // Archived chats are only ever in one of the two tabs, so the
                // split comes first and the search runs inside it.
                return this.conversations
                    .filter(c => !!c.isArchived === this.showArchived)
                    .filter(c => !q || c.haystack.includes(q));
            },

            get archivedCount() {
                return this.conversations.filter(c => c.isArchived).length;
            },

            /* ---------------- composing ---------------- */

            autoGrow() {
                const el = this.$refs.draft;
                el.style.height = 'auto';
                el.style.height = Math.min(el.scrollHeight, 128) + 'px';
            },

            pickFile(files) {
                if (!files || !files.length) return;

                const f = files[0];

                if (f.size > 10 * 1024 * 1024) {
                    this.error = 'That file is larger than 10 MB.';
                    return;
                }

                this.error = '';
                this.file = f;
                this.fileName = f.name;
                this.fileSize = (f.size / 1024 / 1024).toFixed(2) + ' MB';
            },

            clearFile() {
                this.file = null;
                this.fileName = '';
                this.fileSize = '';
                this.$refs.file.value = '';
            },

            // Dragging over a child element fires dragleave on the parent, so
            // the overlay would flicker without this check.
            onDragLeave(event) {
                if (!event.currentTarget.contains(event.relatedTarget)) {
                    this.dragging = false;
                }
            },

            async send() {
                if (this.sending) return;
                if (!this.draft.trim() && !this.file) return;

                this.sending = true;
                this.error = '';

                const form = new FormData();
                form.append('body', this.draft);
                if (this.file) form.append('file', this.file);

                try {
                    const res = await fetch(this.endpoints.send, {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': this.csrf(),
                            'Accept': 'application/json',
                        },
                        body: form,
                    });

                    if (!res.ok) {
                        const data = await res.json().catch(() => ({}));
                        this.error = data.message || 'That message could not be sent.';
                        return;
                    }

                    const data = await res.json();
                    this.messages.push(data.message);
                    this.draft = '';
                    this.clearFile();
                    this.$nextTick(() => {
                        this.autoGrow();
                        this.scrollToBottom();
                    });
                } catch (e) {
                    this.error = 'You appear to be offline. The message was not sent.';
                } finally {
                    this.sending = false;
                }
            },

            async poll() {
                if (!this.activeId) return;

                const after = this.messages.length ? this.messages[this.messages.length - 1].id : 0;

                try {
                    const res = await fetch(this.endpoints.poll + '?after=' + after, {
                        headers: { 'Accept': 'application/json' },
                    });

                    if (!res.ok) return;

                    const data = await res.json();

                    if (data.messages.length) {
                        const atBottom = this.isNearBottom();
                        data.messages.forEach(m => this.messages.push(m));
                        if (atBottom) this.$nextTick(() => this.scrollToBottom());
                    }
                } catch (e) {
                    // A failed poll is not worth telling anyone about; the next
                    // one in six seconds will either work or not.
                }
            },

            /* ---------------- editing ---------------- */

            startEdit(m) {
                this.editingId = m.id;
                this.editBody = m.body;
                this.deletingId = null;
            },

            cancelEdit() {
                this.editingId = null;
                this.editBody = '';
            },

            async saveEdit(m) {
                const res = await fetch(this.endpoints.edit + '/' + m.id, {
                    method: 'PATCH',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': this.csrf(),
                        'Accept': 'application/json',
                    },
                    body: JSON.stringify({ body: this.editBody }),
                });

                if (res.ok) {
                    const data = await res.json();
                    m.body = data.body;
                    this.cancelEdit();
                } else {
                    this.error = 'That message could not be edited.';
                }
            },

            async doDelete(m) {
                const res = await fetch(this.endpoints.edit + '/' + m.id, {
                    method: 'DELETE',
                    headers: {
                        'X-CSRF-TOKEN': this.csrf(),
                        'Accept': 'application/json',
                    },
                });

                if (res.ok) {
                    this.messages = this.messages.filter(x => x.id !== m.id);
                    this.deletingId = null;
                } else {
                    this.error = 'That message could not be deleted.';
                }
            },

            /* ---------------- new chat ---------------- */

            openNew() {
                this.showNew = true;
                this.newType = 'direct';
                this.newName = '';
                this.picked = [];
                this.recipientSearch = '';
            },

            setType(type) {
                this.newType = type;
                // A direct chat has exactly one recipient, so switching back
                // from a group drops all but the first pick.
                if (type === 'direct' && this.picked.length > 1) {
                    this.picked = [this.picked[0]];
                }
            },

            togglePick(id) {
                if (this.newType === 'direct') {
                    this.picked = this.picked.includes(id) ? [] : [id];
                    return;
                }

                this.picked = this.picked.includes(id)
                    ? this.picked.filter(x => x !== id)
                    : [...this.picked, id];
            },

            get filteredRecipients() {
                const q = this.recipientSearch.trim().toLowerCase();

                // Name, address or role. The address matters most for a
                // roll of several hundred, where a name is rarely unique and
                // the institutional address always is.
                return q
                    ? this.recipients.filter(r =>
                        r.name.toLowerCase().includes(q)
                        || r.email.toLowerCase().includes(q)
                        || r.role.toLowerCase().includes(q))
                    : this.recipients;
            },

            get canStart() {
                if (this.newType === 'group') {
                    return this.newName.trim().length > 0 && this.picked.length > 0;
                }

                return this.picked.length === 1;
            },

            /* ---------------- helpers ---------------- */

            csrf() {
                return document.querySelector('meta[name="csrf-token"]').getAttribute('content');
            },

            scrollToBottom() {
                const el = this.$refs.scroll;
                if (el) el.scrollTop = el.scrollHeight;
            },

            isNearBottom() {
                const el = this.$refs.scroll;
                if (!el) return true;

                return el.scrollHeight - el.scrollTop - el.clientHeight < 120;
            },
        };
    }
</script>
