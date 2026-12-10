{{--
    "Where to go" — what each admin screen is actually for.

    The sidebar lists these same three words and has no room to say what any
    of them do. An admin on their first day needs that said once, and both
    the department and the central dashboard have the space for it.

    Same three for either admin: the screens are the same, and only the reach
    differs, which each screen states for itself once you are on it.
--}}
<div class="space-y-4">
    <p class="text-xs font-semibold text-slate-200 uppercase tracking-widest">{{ __('Where to go') }}</p>

    <div class="rounded-2xl bg-white border border-[var(--line)] overflow-hidden divide-y divide-[var(--surface)]">
        @foreach([
            [
                'label' => 'Accounts',
                'hint'  => 'Add people, fix a role, reset a password.',
                'icon'  => 'students',
                'href'  => route('admin.users.index'),
            ],
            [
                'label' => 'Modules',
                'hint'  => 'Create a module, set its lecturer, enrol students.',
                'icon'  => 'modules',
                'href'  => route('admin.courses.index'),
            ],
            [
                'label' => 'Announcements',
                'hint'  => 'Post a notice to staff, to students, or to both.',
                'icon'  => 'announcements',
                'href'  => route('admin.announcements.index'),
            ],
        ] as $shortcut)
            <a href="{{ $shortcut['href'] }}"
               class="group flex items-start gap-3 px-5 py-4 hover:bg-[var(--surface)] transition-colors">
                <span class="rounded-lg bg-[var(--surface)] p-2 text-[var(--brand)] flex-shrink-0 group-hover:bg-white transition-colors">
                    @include('partials.icon', ['name' => $shortcut['icon']])
                </span>
                <div class="min-w-0 flex-1">
                    <p class="text-sm font-medium text-slate-800">{{ __($shortcut['label']) }}</p>
                    <p class="text-xs text-slate-500 mt-0.5">{{ __($shortcut['hint']) }}</p>
                </div>
                <span class="text-slate-300 flex-shrink-0 mt-1 group-hover:text-[var(--brand)] transition-colors">
                    @include('partials.icon', ['name' => 'arrow', 'class' => 'w-4 h-4'])
                </span>
            </a>
        @endforeach
    </div>
</div>
