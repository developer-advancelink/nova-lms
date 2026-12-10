@extends('layouts.app')

@section('title', __('New account'))
@section('page-title', __('New account'))

@section('content')
@php
    $roleLabels = ['student' => 'Student', 'lecturer' => 'Lecturer', 'admin' => 'Administrator'];

    $label = 'block text-xs font-medium text-slate-600 mb-1.5';
    $input = 'w-full rounded-lg bg-[var(--surface)] border border-[var(--line)] px-3 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 outline-none focus:ring-2 focus:ring-[var(--brand)] focus:bg-white transition-all';
@endphp

{{-- Centred as a whole, heading and card together. The listings beside
     these stay full width. --}}
<div class="space-y-6 max-w-2xl mx-auto">

    @include('pages.admin._flash')

    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <h2 class="text-lg font-semibold text-white">{{ __('Create an account') }}</h2>
            <p class="text-xs text-slate-300 mt-0.5">
                {{ __('Set an initial password and pass it to the account holder — NOVA does not send email.') }}
            </p>
        </div>
        {{-- The edit screen has had this; creating one had only the Cancel
             at the foot of the form, a scroll away from the top. --}}
        <a href="{{ route('admin.users.index') }}"
           class="rounded-lg border border-white/30 text-white text-sm font-medium px-4 py-2 hover:bg-white/10 transition-colors flex-shrink-0">
            {{ __('Back to accounts') }}
        </a>
    </div>

    {{-- x-data drives one thing only: hiding the department field for admins,
         who belong to no single department. --}}
    <form method="POST" action="{{ route('admin.users.store') }}"
          x-data="{
              role: '{{ old('role', $roles[0]) }}',
              scope: '{{ old('admin_scope', $scopes[0]->value) }}',
          }"
          class="rounded-2xl bg-white border border-[var(--line)] overflow-hidden">
        @csrf

        <div class="p-6 space-y-5">

            <div>
                <label for="name" class="{{ $label }}">{{ __('Full name') }}</label>
                <input type="text" id="name" name="name" value="{{ old('name') }}" required class="{{ $input }}">
            </div>

            <div>
                <label for="email" class="{{ $label }}">{{ __('Email address') }}</label>
                <input type="email" id="email" name="email" value="{{ old('email') }}" required class="{{ $input }}">
            </div>

            {{-- Every list here comes from AdminDirectory, so the form can
                 only produce an account the acting admin is allowed to
                 produce. The same allow-lists back the validation, so a
                 hand-posted value fails rather than slipping through.

                 Alpine drives visibility only: `role` decides whether the
                 scope picker is relevant, and `scope` decides whether a
                 department is. Both are re-checked server side. --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="role" class="{{ $label }}">{{ __('Role') }}</label>
                    <select id="role" name="role" x-model="role" required class="{{ $input }}">
                        @foreach($roles as $value)
                            <option value="{{ $value }}" @selected(old('role') === $value)>
                                {{ __($roleLabels[$value] ?? ucfirst($value)) }}
                            </option>
                        @endforeach
                    </select>
                </div>

                {{-- Scope: only shown when there is a choice to make. --}}
                <div x-show="role === 'admin' && {{ $mayChooseScope ? 'true' : 'false' }}" x-cloak>
                    <label for="admin_scope" class="{{ $label }}">{{ __('Level of access') }}</label>
                    <select id="admin_scope" name="admin_scope" x-model="scope" class="{{ $input }}">
                        @foreach($scopes as $scope)
                            <option value="{{ $scope->value }}" @selected(old('admin_scope') === $scope->value)>
                                {{ $scope->label() }}
                            </option>
                        @endforeach
                    </select>
                </div>

                @unless($mayChooseScope)
                    {{-- One option means no choice: an admin created here is a
                         department admin like the one creating them. --}}
                    <input type="hidden" name="admin_scope" :value="role === 'admin' ? '{{ $scopes[0]->value }}' : ''">
                @endunless

                {{-- Department: not asked for when the scope spans none. --}}
                <div x-show="!(role === 'admin' && (scope === 'system' || scope === 'all'))" x-cloak>
                    <label for="department" class="{{ $label }}">{{ __('Department') }}</label>

                    @if(count($departments) === 1)
                        <input type="hidden" name="department" value="{{ $departments[0]->value }}">
                        <input type="text" value="{{ $departments[0]->label() }}" readonly
                               class="w-full rounded-lg bg-[var(--surface)] border border-[var(--line)] px-3 py-2.5 text-sm text-slate-500 cursor-not-allowed outline-none">
                    @else
                        <select id="department" name="department" class="{{ $input }}">
                            <option value="">{{ __('Select a department') }}</option>
                            @foreach($departments as $department)
                                <option value="{{ $department->value }}" @selected(old('department') === $department->value)>
                                    {{ $department->label() }}
                                </option>
                            @endforeach
                        </select>
                    @endif
                </div>
            </div>

            {{-- What the chosen level actually means, in words. --}}
            <template x-if="role === 'admin'">
                <p class="text-xs text-slate-500">
                    @foreach($scopes as $scope)
                        <span x-show="scope === '{{ $scope->value }}'">{{ $scope->description() }}</span>
                    @endforeach
                </p>
            </template>

            {{-- Side by side: both are optional details about the person
                 rather than about their access, unlike the role and
                 department pair above. --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="id_number" class="{{ $label }}">{{ __('Staff / Student ID') }} <span class="text-slate-400">{{ __('(optional)') }}</span></label>
                    <input type="text" id="id_number" name="id_number" value="{{ old('id_number') }}" class="{{ $input }}">
                </div>

                <div>
                    {{-- Sets which of the two portraits the account shows,
                         and nothing else — no screen reads it for anything
                         but the picture. Left unset, the profile falls back
                         to a drawn placeholder. --}}
                    <label for="gender" class="{{ $label }}">{{ __('Portrait') }} <span class="text-slate-400">{{ __('(optional)') }}</span></label>
                    <select id="gender" name="gender" class="{{ $input }}">
                        <option value="">{{ __('Not set') }}</option>
                        @foreach(\App\Enums\Gender::cases() as $option)
                            <option value="{{ $option->value }}" @selected(old('gender') === $option->value)>
                                {{ $option->label() }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="pt-2 border-t border-[var(--surface)]">
                <label for="password" class="{{ $label }}">{{ __('Initial password') }}</label>
                <input type="password" id="password" name="password" required class="{{ $input }}">
                <p class="text-xs text-slate-400 mt-1.5">
                    {{ __("At least 12 characters, with uppercase, lowercase, a number and a symbol. It must not contain the account holder's name.") }}
                </p>
            </div>

            <div>
                <label for="password_confirmation" class="{{ $label }}">{{ __('Confirm password') }}</label>
                <input type="password" id="password_confirmation" name="password_confirmation" required class="{{ $input }}">
            </div>

        </div>

        <div class="px-6 py-4 border-t border-[var(--surface)] flex items-center justify-end gap-3">
            <a href="{{ route('admin.users.index') }}"
               class="rounded-lg border border-[var(--line)] text-slate-600 text-sm font-medium px-4 py-2 hover:bg-[var(--surface)] transition-colors">
                {{ __('Cancel') }}
            </a>
            <button type="submit"
                    class="rounded-lg bg-[var(--brand)] text-white text-sm font-medium px-4 py-2 hover:bg-[var(--brand-hover)] transition-colors">
                {{ __('Create account') }}
            </button>
        </div>
    </form>

</div>
@endsection
