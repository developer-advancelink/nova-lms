{{--
    MY ACCOUNT — identity across the top, then the two forms side by side.

    This was two 672px cards centred one above the other, so on anything
    wider than a tablet the page was a narrow ribbon down the middle with
    the width either side unused and a long scroll to reach the password
    fields. The two forms are independent already — separate endpoints,
    separate ids, separate submit buttons — and neither needs more than half
    a screen, so they sit beside each other and the page is half as tall.

    Held here rather than in the three role views, which were byte-identical
    copies of each other; each now includes this one file.
--}}
<div class="space-y-6">

    {{-- Both forms post to this same page and both used to render their own
         copy of session('success'), so saving one lit up a confirmation in
         the other card too. Side by side that would be plainly wrong, so the
         messages are reported once, here, above both. --}}
    @if(session('success'))
        <div class="rounded-lg bg-emerald-50 border border-emerald-200 px-4 py-3 text-sm text-emerald-700">
            {{ session('success') }}
        </div>
    @endif

    @if($errors->any())
        <div class="rounded-lg bg-rose-50 border border-rose-200 px-4 py-3 text-sm text-rose-700">
            <ul class="space-y-1">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @include('pages.shared.account-identity')

    {{-- Renders nothing unless this institution runs profiling and this is
         the student whose profile it is. --}}
    @include('partials.profiling-card')

    {{-- items-start so the shorter card keeps its own height instead of
         stretching to match its neighbour. Two up only from 2xl: the profile
         form puts its fields in pairs, and in half of a 1280 screen those
         pairs are narrower than their own labels. --}}
    <div class="grid grid-cols-1 2xl:grid-cols-2 gap-6 items-start">
        @include('pages.shared.profile')
        @include('pages.shared.password')
    </div>

</div>
