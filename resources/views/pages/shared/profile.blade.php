{{-- SHARED PROFILE PARTIAL --}}
@php
    $user = Auth::user();

    // Staff/Student ID and Department are never editable on your OWN profile,
    // whatever your role. They are set by an admin on /admin/users/{user}/edit,
    // and an admin has no department of their own to edit anyway. This used to
    // read `$user->role === 'admin'`, which was always false because no admin
    // role existed; now that one does, keep the fields locked deliberately
    // rather than offering an input the account endpoint silently ignores.
    $isAdmin = false;

    // Three roles share this screen, but the wording only ever had two
    // branches, so an admin fell through to the student side and was asked
    // for a "Student ID" and a "Program". One lookup, used wherever the
    // wording differs, instead of a second guess at each site.
    $idLabel = match ($user->role) {
        'lecturer' => 'Staff ID',
        'admin'    => 'Staff ID',
        default    => 'Student ID',
    };
    $idPlaceholder = $user->role === 'student' ? 'e.g. 2024-00182' : 'e.g. STAFF-001';

    $departmentLabel = $user->role === 'student' ? 'Program' : 'Department';
    $departmentPlaceholder = $user->role === 'student'
        ? 'e.g. BS Information Technology'
        : 'e.g. Computer Science';

    // Fields only admins can edit
    // These render as locked inputs for regular users
    $locked = 'bg-[var(--surface)] border border-[var(--line)] text-slate-500 cursor-not-allowed';
    $editable = 'bg-[var(--surface)] border border-[var(--line)] focus:ring-2 focus:ring-[var(--brand)] focus:bg-white focus:border-[var(--brand)]';
@endphp

{{-- No max width and no centring any more: pages/shared/account.blade.php
     sets both cards side by side and decides how wide each one gets. --}}
<div class="rounded-2xl bg-white shadow-sm overflow-hidden">

    {{-- HEADER --}}
    <div class="px-6 py-4 border-b border-[var(--line)] flex justify-between items-center">
        <h2 class="text-base font-semibold text-slate-900">{{ __('Profile') }}</h2>
        <button form="profile-form" type="submit"
                class="rounded-lg bg-[var(--brand)] text-white text-sm font-medium px-4 py-2 hover:bg-[var(--brand-hover)] transition-colors">
            {{ __('Save Changes') }}
        </button>
    </div>

    <form id="profile-form"
          method="POST"
          action="{{ $user->accountPath() }}">
        @csrf
        @method('PATCH')

        <div class="p-6 space-y-8">

            {{-- PERSONAL DETAILS --}}
            <div>

                <p class="text-xs font-medium text-slate-400 uppercase tracking-wide mb-4">{{ __('Personal Details') }}</p>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">

                    {{-- FULL NAME — editable --}}
                    <div>
                        <label class="block text-xs font-medium text-slate-600 mb-1.5">{{ __('Full Name') }}</label>
                        <input type="text"
                               name="name"
                               value="{{ old('name', $user->name) }}"
                               class="w-full rounded-lg px-3 py-2.5 text-sm outline-none transition-all {{ $editable }}">
                    </div>

                    {{-- ID NUMBER — admin only --}}
                    <div>
                        <div class="flex items-center justify-between mb-1.5">
                            <label class="text-xs font-medium text-slate-600">
                                {{ $idLabel }}
                            </label>
                            @if(!$isAdmin)
                                <span class="text-[10px] font-medium text-slate-400 bg-[var(--surface)] border border-[var(--line)] rounded-full px-2 py-0.5">
                                    {{ __('Admin only') }}
                                </span>
                            @endif
                        </div>
                        <input type="text"
                               name="id_number"
                               value="{{ old('id_number', $user->id_number) }}"
                               {{ !$isAdmin ? 'readonly' : '' }}
                               placeholder="{{ $idPlaceholder }}"
                               class="w-full rounded-lg px-3 py-2.5 text-sm outline-none transition-all {{ !$isAdmin ? $locked : $editable }}">
                    </div>

                    {{-- EMAIL — editable --}}
                    <div>
                        <label class="block text-xs font-medium text-slate-600 mb-1.5">{{ __('Email Address') }}</label>
                        <input type="email"
                               name="email"
                               value="{{ old('email', $user->email) }}"
                               class="w-full rounded-lg px-3 py-2.5 text-sm outline-none transition-all {{ $editable }}">
                    </div>

                    {{-- DEPARTMENT / PROGRAM — admin only --}}
                    <div>
                        <div class="flex items-center justify-between mb-1.5">
                            <label class="text-xs font-medium text-slate-600">
                                {{ $departmentLabel }}
                            </label>
                            @if(!$isAdmin)
                                <span class="text-[10px] font-medium text-slate-400 bg-[var(--surface)] border border-[var(--line)] rounded-full px-2 py-0.5">
                                    {{ __('Admin only') }}
                                </span>
                            @endif
                        </div>
                        <input type="text"
                               name="department"
                               value="{{ old('department', $user->department) }}"
                               {{ !$isAdmin ? 'readonly' : '' }}
                               placeholder="{{ $departmentPlaceholder }}"
                               class="w-full rounded-lg px-3 py-2.5 text-sm outline-none transition-all {{ !$isAdmin ? $locked : $editable }}">
                    </div>

                </div>

                {{-- BIO — editable --}}
                <div class="mt-4">
                    <label class="block text-xs font-medium text-slate-600 mb-1.5">{{ __('Bio') }}</label>
                    <textarea name="bio"
                              rows="3"
                              class="w-full rounded-lg px-3 py-2.5 text-sm outline-none transition-all resize-none {{ $editable }}">{{ old('bio', $user->bio) }}</textarea>
                </div>

            </div>

        </div>

    </form>

</div>