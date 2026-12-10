{{--
    The line every counsellor screen carries.

    Not decoration. The whole feature rests on people believing it does not
    decide anything, and the place to say so is on the screens where the
    deciding appears to happen — not in a policy document nobody reads.
--}}
<div class="flex items-start gap-3 rounded-2xl bg-white px-5 py-4 shadow-sm">
    <svg aria-hidden="true" class="mt-0.5 h-4 w-4 flex-none text-slate-400" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
        <path stroke-linejoin="round" d="M12 3l7 3v6c0 4-3 7-7 9-4-2-7-5-7-9V6z" />
    </svg>
    <p class="text-[13px] leading-relaxed text-slate-600">
        <strong class="font-semibold text-slate-900">{{ __('Human oversight:') }}</strong>
        {{ __('the system drafts suggestions and tracks progress. A counsellor approves every plan. Psychological profiles are screening aids, not diagnoses, and nothing here decides parole, privileges or release.') }}
    </p>
</div>
