{{--
    The bell, and what is behind it.

    There was a bell here once that was a drawing: no handler, and an unread
    dot reading a variable nothing ever set. It was removed on the grounds
    that chrome which does nothing is worse than chrome which is absent.
    This one is wired to AlertService, which derives everything from rows
    the dashboards already read, so it can never disagree with the screen
    below it.

    Opening the panel marks everything seen -- the dot is "something has
    happened since you last looked", not a per-item inbox. Takes $alerts and
    $unseenAlerts from a composer, so no controller has to know it is here.
--}}
@php
    $tone = [
        'chat'      => 'bg-[var(--brand)]',
        'notice'    => 'bg-slate-400',
        'deadline'  => 'bg-amber-500',
        'grade'     => 'bg-emerald-600',
        'marking'   => 'bg-[var(--brand)]',
        'plan'      => 'bg-[var(--brand)]',
        'wellbeing' => 'bg-rose-600',
    ];
@endphp

<div x-data="{ open: false, unseen: {{ $unseenAlerts }} }" class="relative">

    {{-- Marking seen is a background request. It was a form submit, which
         navigated: the panel opened and the page immediately reloaded out
         from under it, so the thing you clicked to read was never on screen
         long enough to read. --}}
    <button type="button"
            @click="open = !open; if (open && unseen > 0) { unseen = 0; fetch('{{ route('alerts.seen') }}', { method: 'POST', headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' } }) }"
            :aria-expanded="open ? 'true' : 'false'"
            aria-label="{{ trans_choice(':count new alert|:count new alerts', $unseenAlerts, ['count' => $unseenAlerts]) }}"
            class="relative rounded-lg p-2 text-slate-600 transition-colors hover:bg-slate-100 hover:text-slate-900">
        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
            <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.4-1.4A2 2 0 0118 14.2V11a6 6 0 10-12 0v3.2a2 2 0 01-.6 1.4L4 17h5m6 0a3 3 0 11-6 0" />
        </svg>

        <span aria-hidden="true" x-cloak x-show="unseen > 0"
              class="absolute -right-0.5 -top-0.5 flex h-[18px] min-w-[18px] items-center justify-center rounded-full bg-[var(--accent)] px-1 text-[10px] font-semibold text-[var(--ink)]"
              x-text="unseen > 9 ? '9+' : unseen"></span>
    </button>

    <div x-cloak x-show="open" @click.outside="open = false" x-transition
         class="absolute right-0 top-full z-50 mt-2 w-80 overflow-hidden rounded-xl bg-white shadow-lg ring-1 ring-slate-200">

        <div class="flex items-center justify-between border-b border-slate-100 px-4 py-3">
            <p class="text-sm font-semibold text-slate-900">{{ __('Alerts') }}</p>
            @if($alerts->isNotEmpty())
                <p class="text-xs text-slate-400">{{ trans_choice(':count item|:count items', $alerts->count(), ['count' => $alerts->count()]) }}</p>
            @endif
        </div>

        <div class="max-h-96 overflow-y-auto">
            @forelse($alerts as $alert)
                <a href="{{ $alert['href'] }}"
                   class="flex items-start gap-3 border-b border-slate-100 px-4 py-3 transition-colors last:border-b-0 hover:bg-[var(--surface)]">
                    <span aria-hidden="true"
                          class="mt-1.5 h-2 w-2 flex-none rounded-full {{ $tone[$alert['kind']] ?? 'bg-slate-400' }}"></span>
                    <span class="min-w-0 flex-1">
                        <span class="block text-[13px] leading-snug {{ $alert['urgent'] ? 'font-medium text-rose-700' : 'text-slate-800' }}">
                            {{ $alert['title'] }}
                        </span>
                        <span class="mt-0.5 block text-xs text-slate-400">
                            {{ $alert['detail'] }} &middot; {{ $alert['at']->diffForHumans() }}
                        </span>
                    </span>
                </a>
            @empty
                <p class="px-4 py-10 text-center text-sm text-slate-400">
                    {{ __('Nothing waiting for you.') }}
                </p>
            @endforelse
        </div>
    </div>
</div>
