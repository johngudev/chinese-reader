{{--
    Storybook Library page shell.

    A page of its own, not the app layout: the library has its own white
    "Classic" look and its own header (the red 读 seal leads back to the
    shelf). It loads the app's script bundle only for Alpine, which is the
    same Alpine instance the rest of the app uses.
--}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex">

    <title>@yield('title', 'Storybook') · Let’s Read Chinese</title>

    {{-- Serif Chinese for devices with no Songti / SimSun of their own. Same font host the app already uses. --}}
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Noto+Serif+SC:wght@400;600&display=swap" rel="stylesheet">

    @vite(['resources/js/app.js'])

    <!-- Google tag (gtag.js) -->
    <script async src="https://www.googletagmanager.com/gtag/js?id=G-CLDQDHQB7N"></script>
    <script>
        window.dataLayer = window.dataLayer || [];
        function gtag(){dataLayer.push(arguments);}
        gtag('js', new Date());
        gtag('config', 'G-CLDQDHQB7N');
    </script>

    @include('story-library._styles')
</head>
<body class="sl">
    @yield('content')
</body>
</html>
