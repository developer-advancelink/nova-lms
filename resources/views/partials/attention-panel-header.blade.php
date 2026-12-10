{{--
    The head of a "this needs you" panel on an admin dashboard.

    Expects:
      $title  what is wrong
      $hint   one line on why it matters
      $count  how many rows follow

    Five of these across the two dashboards that have a queue. Shared because
    the amber is the whole signal: a shade that drifts on one screen would
    leave the same warning reading as routine on the other.
--}}
<div class="px-6 py-4 border-b border-[var(--surface)] bg-amber-50 flex items-start gap-3">
    <span class="rounded-lg bg-amber-100 p-2 text-amber-700 flex-shrink-0">
        @include('partials.icon', ['name' => 'alert'])
    </span>
    <div class="min-w-0">
        <h3 class="font-semibold text-slate-900">{{ __($title) }}</h3>
        <p class="text-xs text-slate-600 mt-0.5">{{ __($hint) }}</p>
    </div>
    <span class="ml-auto text-xs font-semibold text-amber-800 flex-shrink-0">{{ $count }}</span>
</div>
