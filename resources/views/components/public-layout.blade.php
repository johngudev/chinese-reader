@props(['title' => null])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $title ? $title.' · 识字 Let\'s Read Chinese' : '识字 · Let\'s Read Chinese' }}</title>

    @isset($meta)
        {{ $meta }}
    @endisset

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Noto+Serif+SC:wght@400;600&display=swap" rel="stylesheet">

    <!-- Scripts -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    {{-- The signed-out bar on phones and small tablets: its links sit
         closer together (and, on narrow phones, a size smaller) so all of
         them fit beside the logo, down to 320px. Nothing changes from
         720px up. --}}
    <style>
        @media (max-width: 719px) {
            .guest-bar-links { gap: .25rem; }
            .guest-bar-links a { padding-left: .5rem; padding-right: .5rem; }
        }
        @media (max-width: 379px) {
            .guest-bar-links { gap: .125rem; }
            .guest-bar-links a { padding-left: .375rem; padding-right: .375rem; font-size: 13px; }
        }
        @media (max-width: 339px) {
            .guest-bar-links a { padding-left: .25rem; padding-right: .25rem; }
        }
    </style>

    <!-- Google tag (gtag.js) -->
    <script async src="https://www.googletagmanager.com/gtag/js?id=G-CLDQDHQB7N"></script>
    <script>
        window.dataLayer = window.dataLayer || [];
        function gtag(){dataLayer.push(arguments);}
        gtag('js', new Date());
        gtag('config', 'G-CLDQDHQB7N');
    </script>

    @auth
    <script>
        // Remember a choice for this reader, in the background (POST /preferences).
        // If it fails the page still works; the choice is just not remembered.
        window.savePreference = (name, value) => {
            fetch('/preferences', {
                method: 'POST',
                keepalive: true,   // finishes even when a click leaves the page
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                },
                body: JSON.stringify({ [name]: value }),
            }).catch(() => {});
        };
    </script>
    @endauth
</head>

<body class="font-sans antialiased">
    <div class="min-h-screen bg-gray-100">

        @auth
            {{-- Logged-in visitors get the full application navigation.
                 Safe to include here: navigation.blade.php's auth()->user()
                 calls only run because we're inside @auth (user is non-null). --}}
            @include('layouts.navigation')
            @include('layouts.loading-modal')
        @else
            {{-- Guests get a simple bar: Home · Stories · News Articles · Log in · Sign up.
                 On a phone there is no room for all of it, so the site name
                 and "Home" are left out there (the seal still leads home). --}}
            <nav class="border-b border-gray-100 bg-white">
                <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                    <div class="flex h-16 items-center justify-between">
                        <a href="{{ url('/') }}" class="flex items-center gap-2">
                            <x-application-logo class="block h-9 w-auto fill-current text-gray-800" />
                            <span class="hidden sm:flex"><x-application-wordmark style="height: 15px; width: auto" /></span>
                        </a>

                        <div class="guest-bar-links flex items-center gap-2 sm:gap-3">
                            <a href="{{ url('/') }}"
                               class="hidden rounded-lg px-3 py-2 text-sm font-medium text-gray-600 transition hover:text-gray-900 sm:flex">
                                Home
                            </a>
                            @if (config('story-library.enabled'))
                                <a href="{{ route('story-library.index') }}"
                                   class="whitespace-nowrap rounded-lg px-3 py-2 text-sm font-medium text-gray-600 transition hover:text-gray-900">
                                    Stories
                                </a>
                            @endif
                            @if (config('news-articles.enabled'))
                                <a href="{{ route('news-articles.index') }}"
                                   class="whitespace-nowrap rounded-lg px-3 py-2 text-sm font-medium text-gray-600 transition hover:text-gray-900">
                                    News Articles
                                </a>
                            @endif
                            <a href="{{ route('login') }}"
                               class="whitespace-nowrap rounded-lg px-3 py-2 text-sm font-medium text-gray-600 transition hover:text-gray-900">
                                Log in
                            </a>
                            <a href="{{ route('register') }}"
                               class="inline-flex items-center whitespace-nowrap rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-500">
                                Sign up
                            </a>
                        </div>
                    </div>
                </div>
            </nav>
        @endauth

        {{-- Optional page heading, mirrors the app layout's header slot. --}}
        @isset($header)
            <header class="bg-white shadow">
                <div class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8">
                    {{ $header }}
                </div>
            </header>
        @endisset

        <main>
            {{ $slot }}
        </main>
    </div>
</body>
</html>
