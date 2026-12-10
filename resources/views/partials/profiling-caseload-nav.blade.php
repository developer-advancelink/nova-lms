{{--
    The counsellor's three screens, as tabs.

    Not in the sidebar: the rail is shared with every lecturer, and three
    more rows there would be three dead links for everybody who is not a
    counsellor. Takes $current.
--}}
@php
    $tabs = [
        'caseload'   => ['label' => __('Dashboard'),            'route' => route('profiling.caseload')],
        'plans'      => ['label' => __('Individual plans'),     'route' => route('profiling.plans')],
        'programmes' => ['label' => __('Programmes & pathways'), 'route' => route('profiling.programmes')],
    ];
@endphp

<nav aria-label="{{ __('Caseload') }}" class="flex flex-wrap gap-2 rounded-2xl bg-white px-4 py-3 shadow-sm">
    @foreach($tabs as $key => $tab)
        <a href="{{ $tab['route'] }}"
           @if($key === $current) aria-current="page" @endif
           class="rounded-lg px-4 py-2 text-[13px] transition-colors
                  {{ $key === $current
                        ? 'bg-[var(--brand)] font-medium text-white'
                        : 'text-slate-600 hover:bg-[var(--surface)]' }}">
            {{ $tab['label'] }}
        </a>
    @endforeach
</nav>
