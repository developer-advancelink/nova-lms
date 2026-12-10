@php use Illuminate\Support\Facades\Auth; @endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    {{-- Read by the chat's fetch() calls; anything else posting without a
         form should use this rather than inlining the token into Alpine. --}}
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'NOVA')</title>
    @vite('resources/css/app.css')

    @include('partials.theme')

    {{-- Hide body until styles are ready --}}
    <style>
        body { visibility: hidden; }

        #nova-loader {
            visibility: visible;
            position: fixed;
            inset: 0;
            background: var(--ink);
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 99999;
            opacity: 1;
            transition: opacity 0.3s ease;
        }

        #nova-loader .wordmark {
            text-align: center;
        }

        #nova-loader .title {
            color: white;
            font-family: sans-serif;
            font-size: 1.25rem;
            font-weight: 600;
            letter-spacing: 0.15em;
        }

        #nova-loader .subtitle {
            color: #7C8AA0;
            font-family: sans-serif;
            font-size: 0.6rem;
            letter-spacing: 0.18em;
            text-transform: uppercase;
            margin-top: 6px;
        }

        #nova-loader .dots {
            margin-top: 20px;
            display: flex;
            justify-content: center;
            gap: 6px;
        }

        #nova-loader .dot {
            width: 6px;
            height: 6px;
            border-radius: 50%;
            background: var(--accent);
            animation: nova-pulse 1.2s ease-in-out infinite;
        }

        #nova-loader .dot:nth-child(2) { animation-delay: 0.2s; }
        #nova-loader .dot:nth-child(3) { animation-delay: 0.4s; }

        @keyframes nova-pulse {
            0%, 100% { opacity: 0.2; transform: scale(0.8); }
            50%       { opacity: 1;   transform: scale(1.2); }
        }

        [x-cloak] { display: none !important; }
    </style>
</head>

<body class="nova-canvas min-h-screen font-sans text-slate-900">

    {{-- NOVA LOADING SCREEN --}}
    <div id="nova-loader">
        <div class="wordmark">
            <p class="title">NOVA</p>
            <p class="subtitle">Networked Online Virtual Academy</p>
            <div class="dots">
                <span class="dot"></span>
                <span class="dot"></span>
                <span class="dot"></span>
            </div>
        </div>
    </div>

{{--
    Shell scope. navOpen drives the off-canvas sidebar on phones and tablets;
    the sidebar and topbar are both inside this element, so each reads it from
    the parent Alpine scope. On lg and up the sidebar is always visible and
    navOpen is irrelevant.
--}}
<div x-data="{ navOpen: false }" @keydown.escape.window="navOpen = false">

    {{-- MOBILE NAV BACKDROP --}}
    <div x-cloak
         x-show="navOpen"
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         @click="navOpen = false"
         class="fixed inset-0 bg-black/60 z-40 lg:hidden"
         style="display:none;"></div>

    {{-- SIDEBAR --}}
    @if(Auth::check() && Auth::user()->role === 'admin')
        {{-- Admin manages modules on its own screens, so no course drawer. --}}
        @include('partials.sidebar', [
            'role' => 'admin',
            'basePath' => '/admin',
            'courses' => collect(),
            'showCoursesDrawer' => false,
            'navGroups' => [
                // Named for the work rather than for one kind of admin:
                // every admin sees this group, whether they run one
                // department, both of them, or the system.
                // The icon travels with the item rather than being looked up
                // from the label, so renaming one of these cannot silently
                // leave it without a glyph.
                'Administration' => array_values(array_filter([
                    ['label' => 'Dashboard', 'icon' => 'dashboard', 'href' => '/admin/dashboard', 'active' => request()->is('admin/dashboard')],
                    ['label' => 'Accounts',  'icon' => 'students',  'href' => '/admin/users',     'active' => request()->is('admin/users*')],
                    ['label' => 'Announcements', 'icon' => 'announcements', 'href' => '/admin/announcements', 'active' => request()->is('admin/announcements*')],
                    // Modules belong to a department, so the system admin has
                    // none to manage; the route refuses them either way. Asked
                    // of AdminDirectory rather than re-derived here, so the
                    // link and the route cannot disagree.
                    app(\App\Services\AdminDirectory::class)->managesModules(Auth::user())
                        ? ['label' => 'Modules', 'icon' => 'modules', 'href' => '/admin/courses', 'active' => request()->is('admin/courses*')]
                        : null,
                ])),
                'System' => [
                    ['label' => 'Profile', 'icon' => 'profile', 'href' => '/admin/account', 'active' => request()->is('admin/account*')],
                ],
            ],
        ])
    @elseif(Auth::check() && Auth::user()->role === 'lecturer')
        @include('partials.sidebar', [
            'role' => 'lecturer',
            'basePath' => '/lecturer',
            'courses' => $courses ?? collect(),
        ])
    @else
        @include('partials.sidebar', [
            'role' => 'student',
            'basePath' => '',
            'courses' => $enrolledCourses ?? collect(),
        ])
    @endif

    {{-- MAIN WRAPPER --}}
    <div class="ml-0 lg:ml-56 min-h-screen flex flex-col">

        {{-- TOPBAR --}}
        @if(Auth::check() && Auth::user()->role === 'admin')
            @include('partials.topbar', [
                'role' => 'admin',
                // Same gate as the Modules nav item: offering the system
                // admin a shortcut to a screen that 403s is worse than not
                // offering it.
                'quickActions' => array_values(array_filter([
                    ['label' => 'New account', 'href' => '/admin/users/create'],
                    app(\App\Services\AdminDirectory::class)->managesModules(Auth::user())
                        ? ['label' => 'New module', 'href' => '/admin/courses/create']
                        : null,
                ])),
            ])
        @elseif(Auth::check() && Auth::user()->role === 'lecturer')
            @include('partials.topbar', [
                'role' => 'lecturer',
                'quickActions' => [
                    ['label' => 'New assignment', 'href' => '/lecturer/courses'],
                    ['label' => 'Post announcement', 'href' => '/lecturer/courses'],
                    ['label' => 'New course', 'href' => '/lecturer/courses'],
                ],
            ])
        @else
            @include('partials.topbar', ['role' => 'student'])
        @endif

        {{-- MAIN CONTENT --}}
        {{-- Full width by preference. This briefly carried a 1600px cap,
             back when the dashboard was full-width bands and four stat cards
             spread to 430px each to hold one number and one word. Those
             cards now sit in a column with a rail beside them, so the width
             they get is already bounded by the grid rather than by the
             viewport, and the cap had nothing left to do. --}}
        <main class="flex-1 w-full px-4 sm:px-6 lg:px-8 py-6">
            @include('partials.main')
        </main>

        {{-- FOOTER --}}
        @include('partials.footer')

    </div>

</div>

    {{-- Alpine.js --}}
    <script src="//unpkg.com/alpinejs" defer></script>

    {{-- Hide loader only after ALL resources (including Vite CSS) are fully loaded --}}
    {{-- Wait until Tailwind CSS is actually applied before revealing the page --}}
    <script>
    // Keep loader visible for minimum 800ms regardless of load timing
    // This covers Vite dev mode CSS injection delay
    var loaderStart = Date.now();
    var minDisplay = 800;

    function hideLoader() {
        var elapsed = Date.now() - loaderStart;
        var remaining = Math.max(0, minDisplay - elapsed);
        setTimeout(function () {
            document.body.style.visibility = 'visible';
            var loader = document.getElementById('nova-loader');
            loader.style.opacity = '0';
            setTimeout(function () { loader.style.display = 'none'; }, 300);
        }, remaining);
    }

    window.addEventListener('load', hideLoader);
</script>

</body>
</html>