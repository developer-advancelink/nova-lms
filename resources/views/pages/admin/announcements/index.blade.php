@extends('layouts.app')

@section('title', __('Announcements'))
@section('page-title', __('Announcements'))

@section('content')
@php
    $label = 'block text-xs font-medium text-slate-600 mb-1.5';
    $input = 'w-full rounded-lg bg-[var(--surface)] border border-[var(--line)] px-3 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 outline-none focus:ring-2 focus:ring-[var(--brand)] focus:bg-white transition-all';

    // One audience means no choice to offer; the form states it instead.
    $fixedAudience = count($audiences) === 1 ? $audiences[0] : null;
@endphp

<div class="space-y-6 max-w-3xl mx-auto">

    @include('pages.admin._flash')

    <div>
        <h2 class="text-lg font-semibold text-white">{{ __('Announcements') }}</h2>
        <p class="text-xs text-slate-300 mt-0.5">
            @if($fixedAudience)
                {{ $fixedAudience['hint'] }}
            @else
                Posted to a whole department. Module announcements stay with the lecturer who posts them.
            @endif
        </p>
    </div>

    {{-- POST --}}
    <form method="POST" action="{{ route('admin.announcements.store') }}"
          class="rounded-2xl bg-white border border-[var(--line)] overflow-hidden">
        @csrf

        <div class="p-6 space-y-5">

            <div>
                <label for="department" class="{{ $label }}">{{ __('Audience') }}</label>

                @if($fixedAudience)
                    <input type="hidden" name="department" value="{{ $fixedAudience['value'] }}">
                    <input type="text" value="{{ $fixedAudience['label'] }}" readonly
                           class="w-full rounded-lg bg-[var(--surface)] border border-[var(--line)] px-3 py-2.5 text-sm text-slate-500 cursor-not-allowed outline-none">
                @else
                    <select id="department" name="department" class="{{ $input }}">
                        @foreach($audiences as $audience)
                            <option value="{{ $audience['value'] }}" @selected(old('department') === $audience['value'])>
                                {{ $audience['label'] }}
                            </option>
                        @endforeach
                    </select>
                @endif
            </div>

            {{-- The audience above says WHICH department hears this; this says
                 WHO in it. Offered to every kind of admin, because who a
                 message is for is a property of the message rather than of
                 the rank of whoever is sending it. --}}
            <div x-data="{
                    role: @js(old('audience_role', $defaultRole)),
                    hints: @js(collect($roles)->pluck('hint', 'value'))
                 }">
                <label for="audience_role" class="{{ $label }}">{{ __('Who should see it') }}</label>

                <select id="audience_role" name="audience_role" x-model="role" class="{{ $input }}">
                    @foreach($roles as $role)
                        <option value="{{ $role['value'] }}"
                                @selected(old('audience_role', $defaultRole) === $role['value'])>
                            {{ $role['label'] }}
                        </option>
                    @endforeach
                </select>

                {{-- Rendered server-side for the chosen value, then kept in
                     step by Alpine, so it still reads correctly without JS. --}}
                <p class="text-xs text-slate-400 mt-1.5" x-text="hints[role]">
                    {{ collect($roles)->firstWhere('value', old('audience_role', $defaultRole))['hint'] ?? '' }}
                </p>
            </div>

            <div>
                <label for="title" class="{{ $label }}">{{ __('Title') }}</label>
                <input type="text" id="title" name="title" value="{{ old('title') }}" required maxlength="120"
                       placeholder="{{ __('e.g. Scheduled maintenance this Sunday') }}" class="{{ $input }}">
            </div>

            <div>
                <label for="body" class="{{ $label }}">{{ __('Message') }}</label>
                <textarea id="body" name="body" rows="4" required maxlength="2000"
                          class="{{ $input }} resize-none">{{ old('body') }}</textarea>
            </div>

        </div>

        <div class="border-t border-[var(--line)] px-6 py-3 flex justify-end bg-[#F2F5F9]">
            <button type="submit"
                    class="rounded-lg bg-[var(--brand)] text-white text-sm font-medium px-4 py-2 hover:bg-[var(--brand-hover)] transition-colors">
                {{ __('Post announcement') }}
            </button>
        </div>
    </form>

    {{-- POSTED --}}
    <div x-data="{ withdrawing: null }" class="rounded-2xl bg-white border border-[var(--line)] overflow-hidden">

        <div class="px-6 py-4 border-b border-[var(--surface)]">
            <h3 class="font-semibold text-slate-900">{{ __('Posted') }}</h3>
            <p class="text-xs text-slate-500 mt-0.5">
                {{ trans_choice(':count announcement you can withdraw.|:count announcements you can withdraw.', $announcements->total(), ['count' => $announcements->total()]) }}
            </p>
        </div>

        <div class="divide-y divide-[var(--surface)]">
            @forelse($announcements as $announcement)
                <div class="px-6 py-4">

                    <div class="flex flex-wrap gap-3 justify-between items-start">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <p class="font-medium text-slate-900">{{ $announcement->title }}</p>
                                <span class="text-[10px] font-medium rounded-full px-2 py-0.5
                                    {{ $announcement->isSystemWide() ? 'bg-amber-50 text-amber-700' : 'bg-[var(--surface)] text-[var(--brand)]' }}">
                                    {{ $announcement->audienceLabel() }}
                                </span>
                            </div>
                            <p class="text-sm text-slate-600 mt-1 whitespace-pre-wrap">{{ $announcement->body }}</p>
                            <p class="text-xs text-slate-400 mt-2">
                                {{ $announcement->poster?->name ?? 'Unknown' }}
                                · {{ $announcement->created_at->format('D, d M Y, g:i A') }}
                            </p>
                        </div>

                        <button type="button" @click="withdrawing = {{ $announcement->id }}"
                                x-show="withdrawing !== {{ $announcement->id }}"
                                class="text-xs font-medium text-rose-600 border border-rose-200 rounded-lg px-3 py-1.5 hover:bg-rose-50 transition-colors flex-shrink-0">
                            {{ __('Withdraw') }}
                        </button>
                    </div>

                    {{-- In-page confirmation, never window.confirm: a blocked
                         dialog returns false and the form never submits. --}}
                    <div x-show="withdrawing === {{ $announcement->id }}" x-cloak style="display:none"
                         class="mt-3 rounded-xl bg-rose-50 border border-rose-200 px-4 py-3">
                        <p class="text-sm font-medium text-rose-700 mb-3">
                            {{ __('Withdraw this announcement? It disappears for everyone who has not read it yet.') }}
                        </p>
                        <div class="flex gap-2">
                            <button type="button" @click="withdrawing = null"
                                    class="text-xs font-medium text-slate-600 border border-[var(--line)] bg-white rounded-lg px-3 py-1.5 hover:bg-[var(--surface)] transition-colors">
                                {{ __('Cancel') }}
                            </button>
                            <form method="POST" action="{{ route('admin.announcements.destroy', $announcement) }}">
                                @csrf
                                @method('DELETE')
                                <button type="submit"
                                        class="text-xs font-medium text-white bg-rose-600 rounded-lg px-3 py-1.5 hover:bg-rose-700 transition-colors">
                                    {{ __('Yes, withdraw') }}
                                </button>
                            </form>
                        </div>
                    </div>

                </div>
            @empty
                <div class="px-6 py-10 text-sm text-slate-400 text-center">
                    {{ __('Nothing posted yet.') }}
                </div>
            @endforelse
        </div>

        @if($announcements->hasPages())
            <div class="px-6 py-4 border-t border-[var(--surface)]">
                {{ $announcements->links() }}
            </div>
        @endif

    </div>

</div>
@endsection
