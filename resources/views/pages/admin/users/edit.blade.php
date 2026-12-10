@extends('layouts.app')

@section('title', __('Edit account'))
@section('page-title', __('Edit account'))

@section('content')
@php
    $roleLabels = ['student' => 'Student', 'lecturer' => 'Lecturer', 'admin' => 'Administrator'];
    $label = 'block text-xs font-medium text-slate-600 mb-1.5';
    $input = 'w-full rounded-lg bg-[var(--surface)] border border-[var(--line)] px-3 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 outline-none focus:ring-2 focus:ring-[var(--brand)] focus:bg-white transition-all';
    $isSelf = $user->is(Auth::user());
@endphp

{{-- Centred as a whole, heading and card together. The listings beside
     these stay full width. --}}
<div class="space-y-6 max-w-2xl mx-auto">

    @include('pages.admin._flash')

    <div class="flex items-center justify-between">
        <div>
            <h2 class="text-lg font-semibold text-white">{{ $user->name }}</h2>
            <p class="text-xs text-slate-300 mt-0.5">{{ $user->email }}</p>
        </div>
        <a href="{{ route('admin.users.index') }}"
           class="rounded-lg border border-white/30 text-white text-sm font-medium px-4 py-2 hover:bg-white/10 transition-colors">
            {{ __('Back to accounts') }}
        </a>
    </div>

    {{-- DETAILS --}}
    <form method="POST" action="{{ route('admin.users.update', $user) }}"
          x-data="{
              role: '{{ old('role', $user->role) }}',
              scope: '{{ old('admin_scope', $user->admin_scope ?? $scopes[0]->value) }}',
          }"
          class="rounded-2xl bg-white border border-[var(--line)] overflow-hidden">
        @csrf
        @method('PATCH')

        <div class="p-6 space-y-5">

            <div>
                <label for="name" class="{{ $label }}">{{ __('Full name') }}</label>
                <input type="text" id="name" name="name" value="{{ old('name', $user->name) }}" required class="{{ $input }}">
            </div>

            <div>
                <label for="email" class="{{ $label }}">{{ __('Email address') }}</label>
                <input type="email" id="email" name="email" value="{{ old('email', $user->email) }}" required class="{{ $input }}">
            </div>

            {{-- Role, level and department all come from AdminDirectory, so
                 this form can only ever produce an account the acting admin is
                 allowed to produce. --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="role" class="{{ $label }}">{{ __('Role') }}</label>
                    <select id="role" name="role" x-model="role" required
                            @disabled($isSelf)
                            class="{{ $input }} {{ $isSelf ? 'cursor-not-allowed text-slate-500' : '' }}">
                        @foreach($roles as $value)
                            <option value="{{ $value }}" @selected(old('role', $user->role) === $value)>
                                {{ __($roleLabels[$value] ?? ucfirst($value)) }}
                            </option>
                        @endforeach
                    </select>
                    @if($isSelf)
                        {{-- Disabled inputs are not submitted, and the request
                             rejects a self role change anyway. --}}
                        <input type="hidden" name="role" value="{{ $user->role }}">
                        <p class="text-xs text-slate-400 mt-1.5">{{ __('You cannot change your own role.') }}</p>
                    @endif
                </div>

                <div x-show="role === 'admin'" x-cloak>
                    <label for="admin_scope" class="{{ $label }}">{{ __('Level of access') }}</label>

                    @if($isSelf || ! $mayChooseScope)
                        {{-- Narrowing your own reach is the same lockout risk
                             as demoting yourself; the request rejects it too. --}}
                        <input type="hidden" name="admin_scope" :value="role === 'admin' ? '{{ $user->admin_scope ?? $scopes[0]->value }}' : ''">
                        <input type="text" readonly
                               value="{{ $user->adminScope()?->label() ?? $scopes[0]->label() }}"
                               class="w-full rounded-lg bg-[var(--surface)] border border-[var(--line)] px-3 py-2.5 text-sm text-slate-500 cursor-not-allowed outline-none">
                        @if($isSelf)
                            <p class="text-xs text-slate-400 mt-1.5">{{ __('You cannot change your own level of access.') }}</p>
                        @endif
                    @else
                        <select id="admin_scope" name="admin_scope" x-model="scope" class="{{ $input }}">
                            @foreach($scopes as $scope)
                                <option value="{{ $scope->value }}" @selected(old('admin_scope', $user->admin_scope) === $scope->value)>
                                    {{ $scope->label() }}
                                </option>
                            @endforeach
                        </select>
                    @endif
                </div>

                <div x-show="!(role === 'admin' && (scope === 'system' || scope === 'all'))" x-cloak>
                    <label for="department" class="{{ $label }}">{{ __('Department') }}</label>

                    @if($isSelf)
                        <input type="hidden" name="department" value="{{ $user->department }}">
                        <input type="text" readonly
                               value="{{ $user->departmentEnum()?->label() ?? 'None' }}"
                               class="w-full rounded-lg bg-[var(--surface)] border border-[var(--line)] px-3 py-2.5 text-sm text-slate-500 cursor-not-allowed outline-none">
                        <p class="text-xs text-slate-400 mt-1.5">{{ __('You cannot change your own department.') }}</p>
                    @elseif(count($departments) === 1)
                        <input type="hidden" name="department" value="{{ $departments[0]->value }}">
                        <input type="text" value="{{ $departments[0]->label() }}" readonly
                               class="w-full rounded-lg bg-[var(--surface)] border border-[var(--line)] px-3 py-2.5 text-sm text-slate-500 cursor-not-allowed outline-none">
                    @else
                        <select id="department" name="department" class="{{ $input }}">
                            <option value="">{{ __('Select a department') }}</option>
                            @foreach($departments as $department)
                                <option value="{{ $department->value }}" @selected(old('department', $user->department) === $department->value)>
                                    {{ $department->label() }}
                                </option>
                            @endforeach
                        </select>
                    @endif
                </div>
            </div>

            <template x-if="role === 'admin'">
                <p class="text-xs text-slate-500">
                    @foreach($scopes as $scope)
                        <span x-show="scope === '{{ $scope->value }}'">{{ $scope->description() }}</span>
                    @endforeach
                </p>
            </template>

            @if($user->isLecturer() && $user->taughtCourses()->exists())
                <p class="text-xs text-amber-700 bg-amber-50 border border-amber-200 rounded-lg px-3 py-2">
                    This lecturer owns {{ $user->taughtCourses()->count() }} module(s). Moving them to another
                    department will hide those modules from them until the modules move too.
                </p>
            @endif

            {{-- Side by side: both are optional details about the person
                 rather than about their access, unlike the role and
                 department pair above. --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="id_number" class="{{ $label }}">{{ __('Staff / Student ID') }}</label>
                    <input type="text" id="id_number" name="id_number" value="{{ old('id_number', $user->id_number) }}" class="{{ $input }}">
                </div>

                <div>
                    {{-- Sets which of the two portraits the account shows,
                         and nothing else — no screen reads it for anything
                         but the picture. Left unset, the profile falls back
                         to a drawn placeholder. --}}
                    <label for="gender" class="{{ $label }}">{{ __('Portrait') }}</label>
                    <select id="gender" name="gender" class="{{ $input }}">
                        <option value="">{{ __('Not set') }}</option>
                        @foreach(\App\Enums\Gender::cases() as $option)
                            <option value="{{ $option->value }}" @selected(old('gender', $user->gender) === $option->value)>
                                {{ $option->label() }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div>
                <label for="bio" class="{{ $label }}">{{ __('Bio') }}</label>
                <input type="text" id="bio" name="bio" value="{{ old('bio', $user->bio) }}" class="{{ $input }}">
            </div>

        </div>

        <div class="px-6 py-4 border-t border-[var(--surface)] flex items-center justify-end">
            <button type="submit"
                    class="rounded-lg bg-[var(--brand)] text-white text-sm font-medium px-4 py-2 hover:bg-[var(--brand-hover)] transition-colors">
                {{ __('Save changes') }}
            </button>
        </div>
    </form>

    {{-- PASSWORD RESET --}}
    <form method="POST" action="{{ route('admin.users.password', $user) }}"
          class="rounded-2xl bg-white border border-[var(--line)] overflow-hidden">
        @csrf

        <div class="px-6 py-4 border-b border-[var(--surface)]">
            <h3 class="font-semibold text-slate-900">{{ __('Reset password') }}</h3>
            <p class="text-xs text-slate-500 mt-0.5">
                {{ __('NOVA does not send email, so set a new password here and pass it on directly.') }}
            </p>
        </div>

        <div class="p-6 space-y-5">
            <div>
                <label for="reset_password" class="{{ $label }}">{{ __('New password') }}</label>
                <input type="password" id="reset_password" name="password" required class="{{ $input }}">
            </div>
            <div>
                <label for="reset_password_confirmation" class="{{ $label }}">{{ __('Confirm new password') }}</label>
                <input type="password" id="reset_password_confirmation" name="password_confirmation" required class="{{ $input }}">
            </div>
        </div>

        <div class="px-6 py-4 border-t border-[var(--surface)] flex items-center justify-end">
            <button type="submit"
                    class="rounded-lg border border-[var(--line)] text-slate-600 text-sm font-medium px-4 py-2 hover:bg-[var(--surface)] transition-colors">
                {{ __('Reset password') }}
            </button>
        </div>
    </form>

</div>
@endsection
