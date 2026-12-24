{{--
    The home page: stories first, then the text generator.

    $showcase comes from StoryShowcase (one featured story, the newest
    others, the totals). It is null when the story library is off, missing
    or empty; the page then leaves the stories out and leads with the
    generator instead.

    The page carries its own styles (the .sp rules below) so it needs no
    new Tailwind classes and no asset build.

    The previous home page is welcome-old.blade.php.
--}}
@php
    $showcase = $showcase ?? null;
    $featured = $showcase['featured'] ?? null;
    $hasText  = ! empty($story);

    // The level buttons: the HSK lists of config/vocab.php under a short name.
    // The characters travel in the form and are never shown.
    $levels = [];
    foreach (config('vocab.lists', []) as $list) {
        if (preg_match('/HSK\s*(\d+)/', $list['vocab_list_name'], $found)) {
            $levels[] = ['label' => 'HSK '.$found[1], 'characters' => implode('', $list['characters'])];
        }
    }

    $summary = $showcase
        ? 'Illustrated short stories in Chinese for learners. Tap any word for pinyin and meaning, or get a text written from only the characters you know. Free to read.'
        : 'Read short Chinese texts written from only the characters you know. Try it free, no account needed.';
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>识字 · Let's Read Chinese!</title>
    <meta name="description" content="{{ $summary }}">
    <link rel="canonical" href="{{ url('/') }}">

    <!-- Open Graph (Facebook, iMessage, Slack, Discord, LinkedIn, WhatsApp…) -->
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="识字 · Let's Read Chinese!">
    <meta property="og:url" content="https://letsreadchinese.com">
    <meta property="og:title" content="识字 · Let's Read Chinese!">
    <meta property="og:description" content="{{ $summary }}">
    <meta property="og:image" content="https://letsreadchinese.com/og-image.png">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">

    <!-- Twitter / X -->
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="识字 · Let's Read Chinese!">
    <meta name="twitter:description" content="{{ $summary }}">
    <meta name="twitter:image" content="https://letsreadchinese.com/og-image.png">

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet">
    <link href="https://fonts.bunny.net/css2?family=Noto+Serif+SC:wght@400;600;700&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        .sp {
            --paper: #f7f3ec;
            --ink: #22201c;
            --soft: #5c554b;
            --seal: #1f6b5c;        /* the main color: pine green */
            --seal-deep: #16423c;
            --line: #e3dccd;
            --edge: #d6cdb9;
            --han: #151a19;
            background: var(--paper);
            color: var(--ink);
            font-family: Figtree, ui-sans-serif, system-ui, sans-serif;
            font-size: 16px;
            line-height: 1.55;
        }
        /* The typographic quote marks ’ ‘ “ ” in English text come from this tiny built-in
           font (those four marks of Noto Serif, SIL Open Font License). The Chinese font
           draws them a full character wide, which opened a gap in titles like "What’s".
           Chinese text keeps the Chinese font's own wide marks. */
        @font-face {
            font-family: 'sp-quotes';
            font-weight: 600;
            src: url(data:font/woff2;base64,d09GMgABAAAAAAMIAA4AAAAABnAAAAKzAAEAAAAAAAAAAAAAAAAAAAAAAAAAAAAAGyAcNgZgP1NUQVRaADwRCAqDCIJFATYCJAMSCwwABCAFg2YHIBsqBRHVm+cgvkjgTaOuQsR8CQ4M6jv21cfD83mPnfuSFGAKACN6RWk53fZX4GIAxP/h2h5IZRHxSIOmkmd6v+314lTOOh8LNwY8hgEc8zMWSITSodGOZVIsjiWQK4aKxYIVsGBS51asX1AwYqVmx/UqUEMrbcTEyTMXqiaHCiBQQ38D5ZBDLTacsH+njlv2b9oxhZ3rDu7uIp2CPHVJSxWkCyfDjCOxWv8YT0pFqlIs5ik/Hf7ElDlzpnipbFa2znsd/1beK85BQGqW3kEpE0I1GRrJ0FM6smXrwcCRjQe3RohtB9ftjNGSKhpoIyD6p6UIIcUoG5FJUowBARLiSTQy1xWp8qIhlc3L1hXKZmWryo9///inAISoVNQFBaiBajgRVwBykISQpDxvmL+3ZlE7X1+7qLXiwk/Cl0vc/dT9Tr/nngec/tyK+559KNx774PhxZo/dvpnC7dc+ApwoRpc9OUZi+V6X/rOTe9s6T9o4yCX3N6p6DN29rZVzfu+fW3PRnXXfLCiVdt9On/0z+FRDeus/nBly3Jv686o9urmVtze+RiB/frckbvX/adi/L9e24YKs2L3+320BwaBlH259umXX1hTd+Sxaln2F3x/+icvwa8b3nz4eFapl5fZXagigeDfgQ4AZOqWv+R0nmZZGrUN7cN1iW8M1UWgsEphkVwAgEyghlNlIq+OJyi10NkTWlLHd2odg/2jC2pFqYUa0VPrr14MhlEwYjKMDmI+jKG8y2oTVCj7pKWq0Ha93aKP4ugGFaBHAsNphfZ1pSBlNFZVVebdaiU16FZNlhT8Kog+R0Co8srhSoeFTJzbBbW43zlNJ5bgHc5xJkrEf/cBHHtxWTucrAFEw4MJT97ZfJT5EpL8849jlaJmVfdl9Y0AfpDumGGzyevBCP7YCCo3bxM=) format('woff2');
            unicode-range: U+2018-2019, U+201C-201D;
        }
        .sp-serif { font-family: 'sp-quotes', 'Noto Serif SC', 'Songti SC', Georgia, serif; }
        .sp-serif[lang="zh-Hans"], .sp-serif [lang="zh-Hans"] { font-family: 'Noto Serif SC', 'Songti SC', Georgia, serif; }
        .sp-wrap { max-width: 1120px; margin-left: auto; margin-right: auto; padding-left: 24px; padding-right: 24px; }
        .sp a:focus-visible, .sp button:focus-visible { outline: 2px solid var(--seal-deep); outline-offset: 3px; }

        /* Buttons and links */
        .sp-btn {
            display: inline-flex; align-items: center; justify-content: center;
            min-height: 52px; padding: 0 30px; border: 1px solid transparent; border-radius: 999px;
            font-weight: 600; text-decoration: none; cursor: pointer;
            transition: background-color .15s ease, border-color .15s ease;
        }
        .sp-btn-seal { background: var(--seal); color: #ffffff; }
        .sp-btn-seal:hover { background: var(--seal-deep); }
        .sp-btn-line { background: #ffffff; border-color: var(--edge); color: var(--ink); }
        .sp-btn-line:hover { border-color: var(--soft); }
        .sp-btn-ink { background: var(--ink); color: #ffffff; }
        .sp-btn-ink:hover { background: #000000; }
        .sp-btn-small { min-height: 44px; padding: 0 20px; }
        .sp-link { padding: 10px 0; color: var(--seal-deep); font-weight: 600; text-decoration: underline; text-underline-offset: 3px; }
        .sp-link:hover { color: var(--ink); }
        .sp-actions { display: flex; flex-wrap: wrap; gap: 14px; margin-top: 34px; }
        .sp-kicker { margin: 0 0 20px; font-size: 12px; font-weight: 600; letter-spacing: .26em; text-transform: uppercase; color: var(--seal-deep); }
        .sp-tag { font-size: 12px; font-weight: 600; letter-spacing: .14em; text-transform: uppercase; color: var(--soft); }
        .sp-h2 { margin: 0; font-size: clamp(28px, 3.4vw, 40px); font-weight: 700; line-height: 1.2; }

        /* Top bar */
        .sp-top { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px 24px; padding-top: 20px; padding-bottom: 20px; }
        .sp-brand { display: flex; align-items: center; gap: 12px; color: var(--ink); text-decoration: none; }
        .sp-logo { display: block; height: 40px; width: auto; }
        .sp-brand-name { display: block; height: 17px; width: auto; }
        .sp-nav { display: flex; flex-wrap: wrap; align-items: center; gap: 8px 24px; font-size: 15px; font-weight: 500; }
        .sp-nav-link { padding: 12px 0; color: var(--ink); text-decoration: none; }
        .sp-nav-link:hover { color: var(--seal-deep); }
        /* Phones: the links sit closer so they and the button stay on one row. */
        @media (max-width: 479px) {
            .sp-nav { gap: 8px 14px; font-size: 14px; }
            .sp-nav .sp-btn-small { padding: 0 14px; }
        }
        @media (max-width: 379px) {
            .sp-nav { gap: 8px 10px; font-size: 13px; }
            .sp-nav .sp-btn-small { padding: 0 12px; }
        }

        /* Hero */
        .sp-hero { position: relative; overflow: hidden; }
        .sp-hero-mark {
            position: absolute; right: -60px; top: -120px;
            font-size: clamp(300px, 48vw, 620px); font-weight: 700; line-height: 1;
            color: var(--ink); opacity: .035; pointer-events: none; user-select: none;
        }
        .sp-hero-in { position: relative; display: flex; flex-wrap: wrap; align-items: center; gap: 48px 56px; padding-top: 48px; padding-bottom: 72px; }
        .sp-hero-copy { flex: 1 1 420px; min-width: 0; }
        .sp-h1 { margin: 0; font-size: clamp(36px, 5vw, 58px); font-weight: 700; line-height: 1.14; letter-spacing: -.01em; }
        .sp-lede { margin: 24px 0 0; max-width: 480px; font-size: 19px; line-height: 1.6; color: var(--soft); }
        .sp-fine { margin: 22px 0 0; font-size: 14px; color: var(--soft); }

        /* The featured story, with one word looked up */
        .sp-sample {
            flex: 1 1 440px; min-width: 0; overflow: hidden;
            background: #ffffff; border: 1px solid var(--line); border-radius: 16px;
            box-shadow: 0 24px 48px -32px rgba(34, 32, 28, .45);
        }
        .sp-cover { display: block; width: 100%; height: auto; aspect-ratio: 2.3; object-fit: cover; background: #efe7d8; }
        .sp-sample-body { padding: 24px 28px 26px; }
        .sp-sample-head { display: flex; flex-wrap: wrap; align-items: baseline; justify-content: space-between; gap: 6px 16px; }
        .sp-sample-title { font-size: 22px; font-weight: 600; }
        .sp-sample-title span { padding-left: 6px; font-size: 17px; font-weight: 400; color: var(--soft); }
        .sp-sample-text { margin: 18px 0 0; font-size: 25px; line-height: 1.9; color: var(--han); }
        .sp-pick { padding: 2px 1px; border-radius: 4px; background: #f6e8cb; }
        .sp-lookup {
            display: flex; flex-wrap: wrap; align-items: baseline; gap: 4px 14px;
            margin-top: 16px; padding: 13px 18px;
            background: #fffdf8; border: 1px solid #cfc7b6; border-radius: 10px;
        }
        .sp-lookup-word { font-size: 24px; color: var(--han); }
        .sp-lookup-en { font-size: 15px; color: var(--soft); }
        .sp-sample-foot { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 8px 16px; margin-top: 18px; font-size: 14px; color: var(--soft); }

        /* Shelf */
        .sp-shelf { background: #ffffff; border-top: 1px solid var(--line); border-bottom: 1px solid var(--line); }
        .sp-section { padding-top: 72px; padding-bottom: 80px; }
        .sp-section-head { display: flex; flex-wrap: wrap; align-items: flex-end; justify-content: space-between; gap: 16px 32px; }
        .sp-section-title { flex: 1 1 420px; min-width: 0; }
        .sp-section-title .sp-kicker { margin-bottom: 12px; }
        .sp-sub { margin: 14px 0 0; max-width: 560px; font-size: 17px; color: var(--soft); }
        .sp-cards { display: grid; grid-template-columns: repeat(auto-fill, minmax(min(100%, 300px), 1fr)); gap: 40px 28px; margin-top: 44px; }
        .sp-card { display: block; padding-bottom: 22px; border-bottom: 1px solid var(--line); color: var(--ink); text-decoration: none; }
        .sp-card .sp-cover { border-radius: 8px; }
        .sp-card .sp-tag { margin-top: 16px; }
        .sp-card-title { margin: 8px 0 0; font-size: 24px; font-weight: 600; line-height: 1.25; }
        .sp-card:hover .sp-card-title { color: var(--seal-deep); }
        .sp-card-cn { margin-top: 4px; font-size: 19px; color: var(--han); }
        .sp-card-teaser { margin: 10px 0 0; font-size: 15px; color: var(--soft); }

        /* How reading works */
        .sp-how-title { max-width: 640px; }
        .sp-steps { display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 280px), 1fr)); gap: 36px 40px; margin-top: 40px; }
        .sp-step { padding-top: 20px; border-top: 2px solid var(--ink); }
        .sp-step-n { font-size: 34px; font-weight: 700; line-height: 1; color: var(--seal); }
        .sp-step h3 { margin: 16px 0 0; font-size: 20px; font-weight: 600; }
        .sp-step p { margin: 8px 0 0; color: var(--soft); }

        /* The generator band */
        .sp-gen { position: relative; overflow: hidden; background: var(--seal-deep); color: #ffffff; }
        .sp-gen a:focus-visible, .sp-gen button:focus-visible { outline-color: #ffffff; }
        .sp-gen-mark {
            position: absolute; right: 24px; top: -80px;
            font-size: clamp(220px, 34vw, 440px); font-weight: 700; line-height: 1;
            color: #ffffff; opacity: .08; pointer-events: none; user-select: none;
        }
        .sp-gen-in { position: relative; display: flex; flex-wrap: wrap; align-items: center; gap: 48px 64px; padding-top: 104px; padding-bottom: 108px; }
        .sp-gen-done .sp-gen-in { padding-top: 64px; padding-bottom: 64px; }
        .sp-gen-copy { flex: 1 1 440px; min-width: 0; }
        .sp-gen .sp-kicker { margin-bottom: 16px; font-size: 13px; color: #ffffff; }
        .sp-gen-h { margin: 0; font-size: clamp(34px, 4.4vw, 54px); font-weight: 700; line-height: 1.15; }
        .sp-gen-lede { margin: 22px 0 0; max-width: 540px; font-size: 21px; line-height: 1.6; }
        .sp-gen-fine { margin: 18px 0 0; font-size: 17px; }
        .sp-gen-card { flex: 1 1 420px; min-width: 0; margin: 0; padding: clamp(26px, 3.2vw, 40px); background: #ffffff; color: var(--ink); border-radius: 20px; }
        .sp-gen-card fieldset { min-width: 0; margin: 0; padding: 0; border: 0; }
        .sp-gen-label { padding: 0; font-size: 14px; font-weight: 600; letter-spacing: .12em; text-transform: uppercase; color: var(--soft); }
        .sp-gen-status { margin: 0 0 18px; padding: 12px 16px; border-radius: 10px; background: #edf7ed; color: #1e4620; font-size: 14px; }
        .sp-levels { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px; margin-top: 18px; }
        .sp-level { position: relative; display: block; cursor: pointer; }
        .sp-level input { position: absolute; inset: 0; width: 100%; height: 100%; margin: 0; opacity: 0; cursor: pointer; }
        .sp-level span {
            display: flex; align-items: center; justify-content: center; min-height: 64px;
            background: #ffffff; border: 1px solid var(--edge); border-radius: 12px;
            font-size: 20px; font-weight: 500;
            transition: border-color .15s ease, background-color .15s ease;
        }
        .sp-level:hover span { border-color: var(--soft); }
        .sp-level input:checked + span { background: #e9f3f0; border-color: var(--seal); box-shadow: inset 0 0 0 1px var(--seal); color: var(--seal-deep); font-weight: 600; }
        .sp-level input:focus-visible + span { outline: 2px solid var(--ink); outline-offset: 2px; }
        .sp-gen-go { width: 100%; min-height: 60px; margin-top: 24px; font-size: 18px; }
        .sp-gen .sp-gen-go:focus-visible { outline-color: var(--ink); }

        /* The generated text */
        .sp-result { padding-top: 56px; padding-bottom: 72px; }
        .sp-result-card { max-width: 48rem; margin: 0 auto; overflow: hidden; background: #ffffff; border: 1px solid var(--line); border-radius: 16px; }
        .sp-result-next { max-width: 640px; margin: 36px auto 0; text-align: center; color: var(--soft); }
        .sp-result-next p { max-width: 520px; margin: 0 auto; }
        .sp-result-next .sp-actions { justify-content: center; margin-top: 22px; }

        /* Closing */
        .sp-close { padding-top: 84px; padding-bottom: 76px; text-align: center; }
        .sp-close-mark { font-size: 64px; font-weight: 700; line-height: 1; letter-spacing: .06em; }
        .sp-close h2 { max-width: 620px; margin: 22px auto 0; font-size: clamp(26px, 3vw, 34px); font-weight: 700; line-height: 1.25; }
        .sp-close p { max-width: 520px; margin: 14px auto 0; font-size: 17px; color: var(--soft); }
        .sp-close .sp-actions { justify-content: center; margin-top: 30px; }

        /* Footer */
        .sp-foot { border-top: 1px solid var(--line); }
        .sp-foot-in { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 10px 24px; padding-top: 26px; padding-bottom: 34px; font-size: 14px; color: var(--soft); }
        .sp-foot nav { display: flex; flex-wrap: wrap; gap: 4px 24px; }
        .sp-foot a { padding: 12px 0; color: var(--soft); text-decoration: underline; text-underline-offset: 3px; }
        .sp-foot a:hover { color: var(--ink); }
    </style>

    <!-- Google tag (gtag.js) -->
    <script async src="https://www.googletagmanager.com/gtag/js?id=G-CLDQDHQB7N"></script>
    <script>
    window.dataLayer = window.dataLayer || [];
    function gtag(){dataLayer.push(arguments);}
    gtag('js', new Date());

    gtag('config', 'G-CLDQDHQB7N');
    </script>
</head>

<body class="antialiased">
    @include('layouts.loading-modal')

    <div class="sp">

        {{-- Top bar --}}
        <header class="sp-wrap sp-top">
            <a href="{{ url('/') }}" class="sp-brand">
                <x-application-logo class="sp-logo" />
                <x-application-wordmark class="sp-brand-name" />
            </a>
            <nav class="sp-nav" aria-label="Main">
                @if (config('story-library.enabled'))
                    <a href="{{ route('story-library.index') }}" class="sp-nav-link">Stories</a>
                @endif
                @if (config('news-articles.enabled'))
                    <a href="{{ route('news-articles.index') }}" class="sp-nav-link">News Articles</a>
                @endif
                @auth
                    {{-- Leads to the stories for now: see /dashboard in routes/app.php. --}}
                    <a href="{{ url('/dashboard') }}" class="sp-btn sp-btn-ink sp-btn-small">Dashboard</a>
                @else
                    <a href="{{ route('login') }}" class="sp-nav-link">Log in</a>
                    <a href="{{ route('register') }}" class="sp-btn sp-btn-ink sp-btn-small">Sign up free</a>
                @endauth
            </nav>
        </header>

        <main>

            {{-- Hero --}}
            <section class="sp-hero">
                <div class="sp-serif sp-hero-mark" lang="zh-Hans" aria-hidden="true">读</div>

                <div class="sp-wrap sp-hero-in">
                    <div class="sp-hero-copy">
                        <p class="sp-kicker"><span lang="zh-Hans">汉字阅读</span> · Learn by reading</p>

                        @if ($showcase)
                            <h1 class="sp-serif sp-h1">Short stories in Chinese that you can actually read.</h1>
                            <p class="sp-lede">Illustrated stories written for learners, a few short chapters each. Tap any word to see its pinyin and what it means. Free to read, no account needed.</p>
                        @else
                            <h1 class="sp-serif sp-h1">Read Chinese using only the characters you know.</h1>
                            <p class="sp-lede">Practice reading with short texts written for you, from only the characters you have learned so far.</p>
                        @endif

                        <div class="sp-actions">
                            @if ($showcase)
                                <a href="{{ route('story-library.index') }}" class="sp-btn sp-btn-seal"><span lang="zh-Hans">读故事</span>&nbsp;· Read a story</a>
                            @else
                                <a href="#try" class="sp-btn sp-btn-seal"><span lang="zh-Hans">试一试</span>&nbsp;· Try it</a>
                            @endif
                            @auth
                                <a href="{{ url('/dashboard') }}" class="sp-btn sp-btn-line"><span lang="zh-Hans">继续阅读</span>&nbsp;· Continue</a>
                            @else
                                <a href="{{ route('register') }}" class="sp-btn sp-btn-line"><span lang="zh-Hans">开始阅读</span>&nbsp;· Sign up free</a>
                            @endauth
                        </div>

                        @if ($showcase)
                            <p class="sp-fine">
                                {{ $showcase['totals']['stories'] }} {{ $showcase['totals']['stories'] === 1 ? 'story' : 'stories' }}
                                and {{ $showcase['totals']['chapters'] }} {{ $showcase['totals']['chapters'] === 1 ? 'chapter' : 'chapters' }}
                                on the shelf, with more on the way.
                            </p>
                        @endif
                    </div>

                    @if ($featured)
                        <div class="sp-sample">
                            @if ($featured['cover']['url'])
                                <img class="sp-cover" src="{{ $featured['cover']['url'] }}" alt="Illustration from {{ $featured['english_title'] }}" fetchpriority="high">
                            @else
                                <div class="sp-cover" aria-hidden="true"></div>
                            @endif

                            <div class="sp-sample-body">
                                <div class="sp-sample-head">
                                    <div class="sp-serif sp-sample-title">{{ $featured['english_title'] }} <span lang="zh-Hans">{{ $featured['title'] }}</span></div>
                                    <div class="sp-tag">Chapter 1 of {{ $featured['count'] }}</div>
                                </div>

                                {{-- One line on purpose: a line break here would show as a gap in the Chinese. --}}
                                <p class="sp-serif sp-sample-text" lang="zh-Hans">{{ $featured['before'] }}@if ($featured['word'])<span class="sp-pick">{{ $featured['word']['text'] }}</span>@endif{{ $featured['after'] }}</p>

                                @if ($featured['word'])
                                    <div class="sp-lookup">
                                        <span class="sp-serif sp-lookup-word" lang="zh-Hans">{{ $featured['word']['text'] }}</span>
                                        <span>{{ $featured['word']['pinyin'] }}</span>
                                        <span class="sp-lookup-en">{{ $featured['word']['meaning'] }}</span>
                                    </div>
                                @endif

                                <div class="sp-sample-foot">
                                    <span>Tap a word and this is what you see.</span>
                                    <a class="sp-link" href="{{ $featured['href'] }}">Keep reading →</a>
                                </div>
                            </div>
                        </div>
                    @endif
                </div>
            </section>

            {{-- New on the shelf --}}
            @if ($showcase && $showcase['stories'])
                <section class="sp-shelf">
                    <div class="sp-wrap sp-section">
                        <div class="sp-section-head">
                            <div class="sp-section-title">
                                <p class="sp-kicker"><span lang="zh-Hans">故事书</span> · Storybook</p>
                                <h2 class="sp-serif sp-h2">New on the shelf</h2>
                                <p class="sp-sub">Small, complete stories with a turn at the end: a painting that moves, a robot that cannot lie, a cat with three names.</p>
                            </div>
                            <a class="sp-link" href="{{ route('story-library.index') }}">See all {{ $showcase['totals']['stories'] }} stories →</a>
                        </div>

                        <div class="sp-cards">
                            @foreach ($showcase['stories'] as $card)
                                <a class="sp-card" href="{{ $card['href'] }}">
                                    @if ($card['cover']['url'])
                                        <img class="sp-cover" src="{{ $card['cover']['url'] }}" alt="" loading="lazy">
                                    @else
                                        <div class="sp-cover" aria-hidden="true"></div>
                                    @endif
                                    <div class="sp-tag">{{ $card['count'] }} {{ $card['count'] === 1 ? 'chapter' : 'chapters' }}</div>
                                    <h3 class="sp-serif sp-card-title">{{ $card['english_title'] }}</h3>
                                    <div class="sp-serif sp-card-cn" lang="zh-Hans">{{ $card['title'] }}</div>
                                    <p class="sp-card-teaser">{{ $card['teaser'] }}</p>
                                </a>
                            @endforeach
                        </div>
                    </div>
                </section>
            @endif

            {{-- How reading works --}}
            @if ($showcase)
                <section class="sp-wrap sp-section">
                    <p class="sp-kicker"><span lang="zh-Hans">怎么读</span> · How reading works</p>
                    <h2 class="sp-serif sp-h2 sp-how-title">Everything you need is on the page.</h2>

                    <div class="sp-steps">
                        <div class="sp-step">
                            <div class="sp-serif sp-step-n" lang="zh-Hans" aria-hidden="true">一</div>
                            <h3>Tap any word</h3>
                            <p>Each word opens its pinyin and its meaning, right where you are reading. No dictionary tab, no copy and paste.</p>
                        </div>
                        <div class="sp-step">
                            <div class="sp-serif sp-step-n" lang="zh-Hans" aria-hidden="true">二</div>
                            <h3>Pinyin only when you want it</h3>
                            <p>Stories open in plain characters. Switch pinyin on over every word, or leave it off and see how far you get.</p>
                        </div>
                        <div class="sp-step">
                            <div class="sp-serif sp-step-n" lang="zh-Hans" aria-hidden="true">三</div>
                            <h3>Check yourself in English</h3>
                            <p>Every chapter has an English translation one tap away, words to try with example sentences, and a print sheet for reading on paper.</p>
                        </div>
                    </div>
                </section>
            @endif

            {{-- A text written for you: pick a level, or read the text that was just written --}}
            @if ($levels || $hasText)
                <section class="sp-gen{{ $hasText ? ' sp-gen-done' : '' }}" id="try">
                    <div class="sp-serif sp-gen-mark" lang="zh-Hans" aria-hidden="true">试</div>

                    <div class="sp-wrap sp-gen-in">
                        @if ($hasText)
                            <div class="sp-gen-copy">
                                <p class="sp-kicker"><span lang="zh-Hans">为你而写</span> · Written for you</p>
                                <h2 class="sp-serif sp-gen-h">Here's your text!</h2>
                                <p class="sp-gen-lede">Written using only the characters from the level you picked. Tap any word to see its pinyin and meaning.</p>
                            </div>
                        @else
                            <div class="sp-gen-copy">
                                <p class="sp-kicker"><span lang="zh-Hans">为你而写</span> · Written for you</p>
                                <h2 class="sp-serif sp-gen-h">{{ $showcase ? 'Or have a text written just for you.' : 'Have a text written just for you.' }}</h2>
                                <p class="sp-gen-lede">Pick your HSK level. We write a short new text using only the characters you have learned so far, so every line is one you can read.</p>
                                @guest
                                    <p class="sp-gen-fine">Try it free, no account needed.</p>
                                @endguest
                            </div>

                            <form class="sp-gen-card" id="sp-generate" method="POST" action="{{ url('/') }}">
                                @csrf

                                @if (session('status'))
                                    <p class="sp-gen-status">{{ session('status') }}</p>
                                @endif

                                <fieldset>
                                    <legend class="sp-gen-label">Pick your level</legend>
                                    <div class="sp-levels">
                                        @foreach ($levels as $i => $level)
                                            <label class="sp-level">
                                                <input type="radio" name="characters" value="{{ $level['characters'] }}" @checked($i === 0)>
                                                <span>{{ $level['label'] }}</span>
                                            </label>
                                        @endforeach
                                    </div>
                                </fieldset>

                                <button type="submit" class="sp-btn sp-btn-ink sp-gen-go"><span lang="zh-Hans">试一试</span>&nbsp;· Generate a text</button>
                            </form>
                        @endif
                    </div>
                </section>
            @endif

            @if ($hasText)
                <section class="sp-result">
                    <div class="sp-wrap">
                        <div class="sp-result-card">
                            <x-chinese-passage-article :story="$story" :chinese="$chinese" :english="$english" :definitions="$definitions"/>
                        </div>

                        <div class="sp-result-next">
                            @auth
                                <p>Texts written from your own character list are on your dashboard.</p>
                                <div class="sp-actions">
                                    <a href="{{ url('/dashboard') }}" class="sp-btn sp-btn-seal"><span lang="zh-Hans">继续阅读</span>&nbsp;· Continue</a>
                                    <a href="{{ url('/') }}#try" class="sp-btn sp-btn-line">Generate another</a>
                                </div>
                            @else
                                <p>Like what you read? Create a free account to keep your own character list and get new texts every day.</p>
                                <div class="sp-actions">
                                    <a href="{{ route('register') }}" class="sp-btn sp-btn-seal"><span lang="zh-Hans">免费注册</span>&nbsp;· Sign up to get more texts</a>
                                    <a href="{{ url('/') }}#try" class="sp-btn sp-btn-line">Generate another</a>
                                </div>
                            @endauth
                        </div>
                    </div>
                </section>
            @endif

            {{-- Closing. Left out right after a text was written: the invitation is already under the text. --}}
            @unless ($hasText)
            <section class="sp-wrap sp-close">
                <div class="sp-serif sp-close-mark" lang="zh-Hans">识字</div>
                <h2 class="sp-serif">Read a little Chinese every day.</h2>
                @auth
                    <p>Your characters and your texts are where you left them.</p>
                    <div class="sp-actions">
                        <a href="{{ url('/dashboard') }}" class="sp-btn sp-btn-seal"><span lang="zh-Hans">继续阅读</span>&nbsp;· Continue</a>
                    </div>
                @else
                    <p>A free account remembers the characters you know, writes you new texts every day, and keeps the words you save.</p>
                    <div class="sp-actions">
                        <a href="{{ route('register') }}" class="sp-btn sp-btn-seal"><span lang="zh-Hans">免费注册</span>&nbsp;· Sign up free</a>
                        <a href="{{ route('login') }}" class="sp-btn sp-btn-line"><span lang="zh-Hans">登录</span>&nbsp;· Log in</a>
                    </div>
                @endauth
            </section>
            @endunless

        </main>

        <footer class="sp-foot">
            <div class="sp-wrap sp-foot-in">
                <span><span lang="zh-Hans">识字</span> · Let's Read Chinese</span>
                <nav aria-label="Footer">
                    @if (config('story-library.enabled'))
                        <a href="{{ route('story-library.index') }}">Stories</a>
                    @endif
                    @if (config('news-articles.enabled'))
                        <a href="{{ route('news-articles.index') }}">News</a>
                    @endif
                    <a href="{{ route('privacy') }}">Privacy</a>
                </nav>
            </div>
        </footer>

    </div>

    <script>
        (function () {
            var modal = document.getElementById('loading-modal');
            var form  = document.getElementById('sp-generate');

            if (modal && form) {
                // Writing a text takes a while: cover the page until the answer arrives.
                form.addEventListener('submit', function () { modal.classList.remove('hidden'); });

                // Back button: the browser can restore the page with the cover still up.
                window.addEventListener('pageshow', function (event) {
                    if (event.persisted) { modal.classList.add('hidden'); }
                });
            }

            @if ($hasText)
                // A text was just written: bring it into view.
                document.addEventListener('DOMContentLoaded', function () {
                    var calm = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
                    document.getElementById('try')?.scrollIntoView({ behavior: calm ? 'auto' : 'smooth', block: 'start' });
                });
            @endif
        })();
    </script>
</body>
</html>
