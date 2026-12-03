{{-- No pt-6 here: the wrapper in layouts/app.blade.php already applies py-6,
     and the two together pushed every page down by 48px of nothing. --}}
<main class="relative z-0 flex-1">
    <div class="space-y-6">
        @yield('content')
    </div>
</main>