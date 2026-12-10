@extends('layouts.app')

@section('title', __('New module'))
@section('page-title', __('New module'))

@section('content')
@php
    $label = 'block text-xs font-medium text-slate-600 mb-1.5';
    $input = 'w-full rounded-lg bg-[var(--surface)] border border-[var(--line)] px-3 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 outline-none focus:ring-2 focus:ring-[var(--brand)] focus:bg-white transition-all';

    // The department picker exists so the lecturer list can be narrowed to
    // the people who may own the module. An admin who runs one department
    // has nothing to narrow: the list is already right. Leaving the picker
    // in made them choose their own department from a menu of one before
    // the rest of the form would turn on at all.
    $onlyDepartment = count($departments) === 1 ? $departments[0] : null;
@endphp

{{-- Centred as a whole, heading and card together. The listings beside
     these stay full width. --}}
<div class="space-y-6 max-w-2xl mx-auto">

    @include('pages.admin._flash')

    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <h2 class="text-lg font-semibold text-white">{{ __('Create a module') }}</h2>
            <p class="text-xs text-slate-300 mt-0.5">
                @if($onlyDepartment)
                    {{ __('For :department. Only lecturers in this department can own it.', ['department' => $onlyDepartment->label()]) }}
                @else
                    {{ __('Pick the department first — only lecturers from that department can own the module.') }}
                @endif
            </p>
        </div>
        {{-- The way back. Cancel is at the foot of the form, which on a long
             form is a scroll away from where you realise you want it. --}}
        <a href="{{ route('admin.courses.index') }}"
           class="rounded-lg border border-white/30 text-white text-sm font-medium px-4 py-2 hover:bg-white/10 transition-colors flex-shrink-0">
            {{ __('Back to modules') }}
        </a>
    </div>

    {{-- The lecturer list is filtered client-side by the chosen department.
         The server enforces the same rule, so this is convenience, not the
         actual guard. --}}
    <form method="POST" action="{{ route('admin.courses.store') }}"
          x-data="{
              department: '{{ old('department', $onlyDepartment?->value ?? '') }}',
              lecturers: {{ Js::from($lecturers) }},
              get available() { return this.department ? (this.lecturers[this.department] ?? []) : []; }
          }"
          class="rounded-2xl bg-white border border-[var(--line)] overflow-hidden">
        @csrf

        <div class="p-6 space-y-5">

            @if($onlyDepartment)
                {{-- Settled, and said in the heading above rather than shown
                     as a control with nothing to decide. The value is still
                     posted, and the server checks it against the same
                     allow-list this list came from. --}}
                <input type="hidden" name="department" value="{{ $onlyDepartment->value }}">
            @else
                <div>
                    <label for="department" class="{{ $label }}">{{ __('Department') }}</label>
                    <select id="department" name="department" x-model="department" required class="{{ $input }}">
                        <option value="">{{ __('Select a department') }}</option>
                        @foreach($departments as $dept)
                            <option value="{{ $dept->value }}">{{ $dept->label() }}</option>
                        @endforeach
                    </select>
                </div>
            @endif

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="code" class="{{ $label }}">{{ __('Module code') }}</label>
                    <input type="text" id="code" name="code" value="{{ old('code') }}" placeholder="{{ __('e.g. PE103') }}" required class="{{ $input }}">
                </div>
                <div>
                    <label for="lecturer_id" class="{{ $label }}">{{ __('Lecturer') }}</label>
                    {{-- With the department settled there is no gate left to
                         describe, so the placeholder is rendered here rather
                         than switched at runtime. The reactive version is
                         kept for the admin who does still choose — and it
                         now sets x-text on the option itself: a <span>
                         inside an <option> is not valid markup, and what
                         survived parsing was down to the browser. --}}
                    <select id="lecturer_id" name="lecturer_id" required class="{{ $input }}"
                            @if(! $onlyDepartment) :disabled="!department" @endif>
                        @if($onlyDepartment)
                            <option value="">{{ __('Select a lecturer') }}</option>
                        @else
                            <option value="" x-text="department ? 'Select a lecturer' : 'Pick a department first'"></option>
                        @endif
                        <template x-for="lecturer in available" :key="lecturer.id">
                            <option :value="lecturer.id" x-text="lecturer.name"
                                    :selected="lecturer.id == {{ old('lecturer_id', 0) }}"></option>
                        </template>
                    </select>
                    <p x-show="department && available.length === 0" x-cloak class="text-xs text-rose-600 mt-1.5">
                        {{ __('No lecturers in this department yet — create one first.') }}
                    </p>
                </div>
            </div>

            <div>
                <label for="name" class="{{ $label }}">{{ __('Module name') }}</label>
                <input type="text" id="name" name="name" value="{{ old('name') }}" required class="{{ $input }}">
            </div>

            <div>
                <label for="description" class="{{ $label }}">{{ __('Description') }} <span class="text-slate-400">{{ __('(optional)') }}</span></label>
                <textarea id="description" name="description" rows="3" class="{{ $input }}">{{ old('description') }}</textarea>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="start_date" class="{{ $label }}">{{ __('Start date') }}</label>
                    <input type="date" id="start_date" name="start_date" value="{{ old('start_date') }}" required class="{{ $input }}">
                </div>
                <div>
                    <label for="end_date" class="{{ $label }}">{{ __('End date') }}</label>
                    <input type="date" id="end_date" name="end_date" value="{{ old('end_date') }}" required class="{{ $input }}">
                </div>
            </div>

        </div>

        <div class="px-6 py-4 border-t border-[var(--surface)] flex items-center justify-end gap-3">
            <a href="{{ route('admin.courses.index') }}"
               class="rounded-lg border border-[var(--line)] text-slate-600 text-sm font-medium px-4 py-2 hover:bg-[var(--surface)] transition-colors">
                {{ __('Cancel') }}
            </a>
            <button type="submit"
                    class="rounded-lg bg-[var(--brand)] text-white text-sm font-medium px-4 py-2 hover:bg-[var(--brand-hover)] transition-colors">
                {{ __('Create module') }}
            </button>
        </div>
    </form>

</div>
@endsection
