<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'Laravel') }}</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>

    <!-- Google tag (gtag.js) -->
    <script async src="https://www.googletagmanager.com/gtag/js?id=G-CLDQDHQB7N"></script>
    <script>
    window.dataLayer = window.dataLayer || [];
    function gtag(){dataLayer.push(arguments);}
    gtag('js', new Date());

    gtag('config', 'G-CLDQDHQB7N');
    </script>

    <body class="font-sans text-gray-900 antialiased">
        <div class="min-h-screen flex flex-col sm:justify-center items-center pt-6 sm:pt-0 bg-gray-100">
            <div>
                <a href="/">
                    <x-application-logo class="w-20 h-20 fill-current text-gray-500" />
                </a>
            </div>

            <div class="w-full sm:max-w-md mt-6 px-6 py-4 bg-white shadow-md overflow-hidden sm:rounded-lg">
                {{ $slot }}
            </div>

            {{-- The public pages a visitor can read without an account. --}}
            @if (config('story-library.enabled') || config('news-articles.enabled'))
                <div class="mt-6 flex items-center gap-4 text-sm text-gray-500">
                    <a href="{{ url('/') }}" class="hover:text-gray-900">Home</a>
                    @if (config('story-library.enabled'))
                        <a href="{{ route('story-library.index') }}" class="hover:text-gray-900">Stories</a>
                    @endif
                    @if (config('news-articles.enabled'))
                        <a href="{{ route('news-articles.index') }}" class="hover:text-gray-900">News</a>
                    @endif
                </div>
            @endif
        </div>
    </body>
</html>
