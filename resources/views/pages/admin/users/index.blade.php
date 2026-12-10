@extends('layouts.app')

@section('title', __('Accounts'))
@section('page-title', __('Accounts'))

@section('content')
<div class="space-y-6"
     x-data="{
         confirmOpen: false, confirmAction: '', confirmTitle: '',
         confirmBody: '', confirmCta: 'Delete',
         ask(action, title, body, cta = 'Delete') {
             this.confirmAction = action; this.confirmTitle = title;
             this.confirmBody = body; this.confirmCta = cta;
             this.confirmOpen = true;
         },
         closeConfirm() { this.confirmOpen = false; }
     }"
     @keydown.escape.window="closeConfirm()">

    @include('pages.admin._flash')

    {{-- HEADER --}}
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <h2 class="text-lg font-semibold text-white">
                {{ Auth::user()->isSuperAdmin() ? 'Administrators' : 'Accounts' }}
            </h2>
            @php
                // The count describes whatever is on screen, so an active
                // department filter outranks the admin's own scope here.
                $filtered = \App\Models\Department::tryFromValue(request('department'));
            @endphp
            <p class="text-xs text-slate-300 mt-0.5">
                {{ trans_choice(':count account|:count accounts', $users->total(), ['count' => $users->total()]) }}
                @if($filtered)
                    {{ __('in :department', ['department' => $filtered->label()]) }}
                @elseif(Auth::user()->isSuperAdmin())
                    {{ __('— admin accounts only') }}
                @elseif(Auth::user()->overseesAllDepartments())
                    {{ __('across every department') }}
                @else
                    {{ __('in :department', ['department' => Auth::user()->departmentEnum()?->label() ?? __('your department')]) }}
                @endif
            </p>

            {{-- Breakdown by role, so the mix is legible before scrolling. --}}
            <div class="flex flex-wrap items-center gap-3 mt-2">
                @foreach(['student' => 'Students', 'lecturer' => 'Lecturers', 'admin' => 'Administrators'] as $key => $label)
                    <span class="flex items-center gap-1.5 text-xs text-slate-300">
                        <span class="w-1.5 h-1.5 rounded-full
                            {{ $key === 'admin' ? 'bg-amber-500' : ($key === 'lecturer' ? 'bg-violet-500' : 'bg-slate-400') }}"></span>
                        <span class="font-medium text-white">{{ $roleCounts[$key] ?? 0 }}</span>
                        {{ $label }}
                    </span>
                @endforeach
            </div>
        </div>
        <a href="{{ route('admin.users.create') }}"
           class="rounded-lg bg-[var(--accent)] text-[var(--ink)] text-sm font-semibold px-4 py-2 hover:bg-[var(--accent-hover)] transition-colors">
            {{ __('New account') }}
        </a>
    </div>

    {{-- FILTERS --}}
    <form method="GET" action="{{ route('admin.users.index') }}"
          class="rounded-2xl bg-white border border-[var(--line)] px-6 py-4 flex flex-wrap items-end gap-4">

        <div class="flex-1 min-w-full sm:min-w-48">
            <label for="q" class="block text-xs font-medium text-slate-600 mb-1.5">{{ __('Search') }}</label>
            <input type="text" id="q" name="q" value="{{ request('q') }}" placeholder="{{ __('Name or email') }}"
                   class="w-full rounded-lg bg-[var(--surface)] border border-[var(--line)] px-3 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 outline-none focus:ring-2 focus:ring-[var(--brand)] focus:bg-white transition-all">
        </div>

        {{-- Shown only when the list can span more than one department, which
             rules out a department admin. --}}
        @if($spansDepartments)
            <div class="w-full sm:w-48">
                <label for="department" class="block text-xs font-medium text-slate-600 mb-1.5">{{ __('Department') }}</label>
                <select id="department" name="department"
                        class="w-full rounded-lg bg-[var(--surface)] border border-[var(--line)] px-3 py-2.5 text-sm text-slate-900 outline-none focus:ring-2 focus:ring-[var(--brand)] focus:bg-white transition-all">
                    <option value="">{{ __('All departments') }}</option>
                    @foreach($departments as $department)
                        <option value="{{ $department->value }}" @selected(request('department') === $department->value)>
                            {{ $department->label() }}
                        </option>
                    @endforeach
                    @if($showNoDepartmentOption)
                        <option value="none" @selected(request('department') === 'none')>{{ __('Administers the system') }}</option>
                    @endif
                </select>
            </div>
        @endif

        <div class="w-full sm:w-40">
            <label for="role" class="block text-xs font-medium text-slate-600 mb-1.5">{{ __('Role') }}</label>
            <select id="role" name="role"
                    class="w-full rounded-lg bg-[var(--surface)] border border-[var(--line)] px-3 py-2.5 text-sm text-slate-900 outline-none focus:ring-2 focus:ring-[var(--brand)] focus:bg-white transition-all">
                <option value="">{{ __('All roles') }}</option>
                @foreach(['student', 'lecturer', 'admin'] as $role)
                    <option value="{{ $role }}" @selected(request('role') === $role)>{{ ucfirst($role) }}</option>
                @endforeach
            </select>
        </div>

        <button type="submit"
                class="rounded-lg bg-[var(--brand)] text-white text-sm font-medium px-4 py-2.5 hover:bg-[var(--brand-hover)] transition-colors">
            {{ __('Filter') }}
        </button>

        @if(request()->hasAny(['q', 'department', 'role']))
            <a href="{{ route('admin.users.index') }}"
               class="rounded-lg border border-[var(--line)] text-slate-600 text-sm font-medium px-4 py-2.5 hover:bg-[var(--surface)] transition-colors">
                {{ __('Clear') }}
            </a>
        @endif
    </form>

    {{-- TABLE --}}
    <div class="rounded-2xl bg-white border border-[var(--line)] overflow-x-auto">
        {{-- Dropped for a department admin, whose every row carries the same
             department: a column of one repeated word costs the name and the
             email the width they need. The spans are written out either way
             so the class names survive the CSS build, which never sees a
             value this file only computes. --}}
        <div class="grid grid-cols-12 min-w-[620px] px-6 py-3 text-[10px] font-semibold text-slate-400 uppercase tracking-widest bg-[var(--surface)] border-b border-[var(--line)]">
            <div class="{{ $spansDepartments ? 'col-span-3' : 'col-span-4' }}">{{ __('Name') }}</div>
            <div class="{{ $spansDepartments ? 'col-span-3' : 'col-span-4' }}">{{ __('Email') }}</div>
            <div class="col-span-2">{{ __('Role') }}</div>
            @if($spansDepartments)
                <div class="col-span-2">{{ __('Department') }}</div>
            @endif
            <div class="col-span-2 text-right">{{ __('Actions') }}</div>
        </div>

        {{-- Rows arrive ordered by role (students, lecturers, admins) then
             name, so a heading is emitted each time the role changes. A role
             that spans a page boundary gets its heading again on the next
             page, which is the behaviour you want. --}}
        @php $currentRole = null; @endphp

        <div class="divide-y divide-[var(--surface)]">
            @forelse($users as $user)

                @if($user->role !== $currentRole)
                    @php $currentRole = $user->role; @endphp
                    <div class="min-w-[620px] px-6 py-2.5 bg-[#F2F6FA] border-y border-[var(--line)] flex items-center gap-2">
                        <span class="w-1.5 h-1.5 rounded-full
                            {{ $user->isAdmin() ? 'bg-amber-500' : ($user->isLecturer() ? 'bg-violet-500' : 'bg-slate-400') }}"></span>
                        <p class="text-[11px] font-semibold text-slate-600 uppercase tracking-widest">
                            {{ $user->roleGroupLabel() }}
                        </p>
                        <span class="text-[11px] text-slate-400">
                            {{ $roleCounts[$user->role] ?? 0 }}
                        </span>
                    </div>
                @endif

                <div class="grid grid-cols-12 min-w-[620px] px-6 py-4 items-center text-sm hover:bg-[var(--surface)] transition-colors">

                    <div class="{{ $spansDepartments ? 'col-span-3' : 'col-span-4' }}">
                        <p class="font-medium text-slate-800">{{ $user->name }}</p>
                        @if($user->id_number)
                            <p class="text-xs text-slate-400 mt-0.5">{{ $user->id_number }}</p>
                        @endif
                    </div>

                    <div class="{{ $spansDepartments ? 'col-span-3' : 'col-span-4' }} text-slate-500 truncate">{{ $user->email }}</div>

                    <div class="col-span-2">
                        <span class="text-xs font-medium rounded-full px-2.5 py-0.5 {{ $user->rolePillClasses() }}">
                            {{ ucfirst($user->role) }}
                        </span>
                    </div>

                    @if($spansDepartments)
                        <div class="col-span-2">
                            @if($dept = $user->departmentEnum())
                                <span class="text-xs font-medium rounded-full px-2.5 py-0.5 {{ $dept->pillClasses() }}">
                                    {{ $dept->value }}
                                </span>
                            @elseif($user->isAdmin())
                                <span class="text-xs font-medium rounded-full px-2.5 py-0.5 {{ $user->adminScope()?->pillClasses() ?? 'bg-[var(--surface)] text-slate-600' }}">
                                    {{ $user->adminScope()?->shortLabel() ?? 'System' }}
                                </span>
                            @else
                                {{-- Fail-closed state: this account can see nothing. --}}
                                <span class="text-xs font-medium rounded-full px-2.5 py-0.5 bg-rose-50 text-rose-700">
                                    {{ __('No department') }}
                                </span>
                            @endif
                        </div>
                    @endif

                    <div class="col-span-2 flex justify-end gap-2">
                        <a href="{{ route('admin.users.edit', $user) }}"
                           class="text-xs font-medium text-white bg-[var(--brand)] rounded-lg px-3 py-1.5 hover:bg-[var(--brand-hover)] transition-colors">
                            {{ __('Edit') }}
                        </a>
                        @unless($user->is(Auth::user()))
                            <button type="button"
                                    @click="ask(
                                        @js(route('admin.users.destroy', $user)),
                                        @js('Delete '.$user->name.'?'),
                                        @js($user->isLecturer()
                                            ? 'If this lecturer owns any modules the deletion will be refused, so you can reassign them first. Otherwise the account is removed permanently.'
                                            : 'This removes the account and every enrollment, submission and message belonging to it. This cannot be undone.')
                                    )"
                                    class="text-xs font-medium text-slate-600 border border-[var(--line)] rounded-lg px-3 py-1.5 hover:bg-rose-50 hover:text-rose-700 hover:border-rose-200 transition-colors">
                                {{ __('Delete') }}
                            </button>
                        @endunless
                    </div>

                </div>
            @empty
                <p class="px-6 py-10 text-sm text-slate-400 text-center">{{ __('No accounts match these filters.') }}</p>
            @endforelse
        </div>
    </div>

    @if($users->hasPages())
        <div>{{ $users->links() }}</div>
    @endif

    @include('pages.admin._confirm-delete')

</div>
@endsection
