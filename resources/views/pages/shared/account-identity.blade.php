{{--
    Who you are, across the top of the account page.

    The avatar, the role and the course list used to sit inside the profile
    form, interleaved with the fields — which made read-only facts look like
    part of what you were editing, and the locked "Role" box in particular
    read as an input that simply refused to work. Gathered here instead, so
    the form below holds only the things you can actually change.
--}}
@php
    $user = Auth::user();

    // An admin is never enrolled in anything and never teaches anything, so
    // for them this strip could only ever report that it was empty.
    $showCourses = ! $user->isAdmin();

    $department = $user->departmentEnum();
@endphp

<div class="rounded-2xl bg-white shadow-sm overflow-hidden">

    <div class="p-6 flex flex-wrap items-center gap-5">

        {{-- The same portrait the sidebar and top bar show, at the size this
             page has room for. --}}
        @include('partials.avatar', ['user' => $user, 'class' => 'w-16 h-16 rounded-xl'])

        <div class="flex-1 min-w-[14rem]">
            <h2 class="text-xl font-semibold text-slate-900">{{ $user->name }}</h2>
            <div class="flex flex-wrap items-center gap-2 mt-1.5">
                {{-- roleLabel() already carries the department — "SPT Admin",
                     "PE Student" — so a second department pill beside it
                     would only say the same word twice. --}}
                <span class="text-xs font-medium rounded-full px-2.5 py-0.5 {{ $department?->pillClasses() ?? 'bg-[var(--surface)] text-slate-600' }}">
                    {{ $user->roleLabel() }}
                </span>
                <span class="text-sm text-slate-500">{{ $user->email }}</span>
            </div>
        </div>

        <button type="button"
                class="text-xs font-medium text-slate-600 border border-[var(--line)] rounded-lg px-3 py-2 hover:bg-[var(--surface)] transition-colors flex-shrink-0">
            {{ __('Upload photo') }}
        </button>

    </div>

    @if($showCourses)
        <div class="px-6 py-4 border-t border-[var(--line)]">
            <p class="text-xs font-medium text-slate-400 uppercase tracking-wide mb-2.5">
                {{ $user->role === 'lecturer' ? 'Courses Teaching' : 'Enrolled Courses' }}
            </p>
            <div class="flex flex-wrap gap-2">
                @forelse($courses as $course)
                    <span class="text-xs font-medium text-[var(--brand)] bg-[var(--surface)] border border-[var(--line)] rounded-full px-3 py-1">
                        {{ $course->code }} — {{ $course->name }}
                    </span>
                @empty
                    <span class="text-xs text-slate-400">
                        {{ $user->role === 'lecturer' ? 'No courses assigned yet.' : 'Not enrolled in any courses yet.' }}
                    </span>
                @endforelse
            </div>
        </div>
    @endif

</div>
