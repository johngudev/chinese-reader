{{--
    The News shelf. Every valid article in the article folder, newest
    first. Its first page is the day's front page; older pages are the
    archive.

    $state    ok | empty | no-matches | unavailable
    $cards    from ArticlePresenter::card()
    $total    articles in the whole archive, not the filtered view
    $lengths  chapter counts that actually occur
    $filters  ['q' => string, 'length' => int|null]
    $pager    ['page', 'pages', 'previous', 'next']

    Public, and open to search engines. Sits inside the app's own layout:
    its nav bar on top (guests get the signed-out bar) and its page header
    ("中文 · English", like every other page). Cards are plain links: no
    word lookups inside them.

    An article is normally one chapter. The chapter-count filter and the
    chapter count on a card only appear for the occasional longer one.
--}}
@php
    $hasLonger = $lengths !== [] && max($lengths) > 1;
@endphp

<x-public-layout title="News">
    <x-slot name="meta">
        <meta name="description" content="The news in short, simple Chinese for learners, with pinyin, word meanings and an English translation. Free to read.">
        @if ($filters['q'] !== '' || $filters['length'] !== null)
            {{-- A search or filter result is a view of the shelf, not a page of its own. --}}
            <meta name="robots" content="noindex, follow">
        @else
            <link rel="canonical" href="{{ route('news-articles.index', $pager['page'] > 1 ? ['page' => $pager['page']] : []) }}">
        @endif
        @include('news-articles._styles')
    </x-slot>

    <x-slot name="header">
        <div class="flex items-center justify-between gap-4">
            <h2 class="text-xl font-semibold leading-tight text-gray-800">新闻 · News</h2>
            @if ($state !== 'unavailable')
                <span class="text-sm text-gray-500">{{ $total }} {{ $total === 1 ? 'article' : 'articles' }}</span>
            @endif
        </div>
    </x-slot>

    <div class="na na-page">
        <div class="na-frame">
            @if ($state === 'ok' || $state === 'no-matches')
                <div class="na-navhead na-navhead-end">
                    <form class="na-filters" method="GET" action="{{ route('news-articles.index') }}" role="search">
                        <input type="search" name="q" value="{{ $filters['q'] }}" maxlength="100" aria-label="Search articles" placeholder="Search headlines or Chinese text">
                        @if ($hasLonger)
                            <select name="length" aria-label="Chapter count" onchange="this.form.submit()">
                                <option value="">All lengths</option>
                                @foreach ($lengths as $length)
                                    <option value="{{ $length }}" @selected($filters['length'] === $length)>{{ $length }} {{ $length === 1 ? 'chapter' : 'chapters' }}</option>
                                @endforeach
                            </select>
                        @endif
                        <noscript><button type="submit">Search</button></noscript>
                    </form>
                </div>
            @endif

            @if ($state === 'ok')
                <div class="na-grid">
                    @foreach ($cards as $card)
                        <a class="na-card" href="{{ $card['href'] }}">
                            @include('news-articles._art', ['picture' => $card['cover'], 'eager' => $loop->index < 3])
                            <div class="na-meta">{{ $card['date'] }}@if ($card['count'] > 1)<span>{{ $card['count'] }} chapters</span>@endif</div>
                            <h2>{{ $card['english_title'] }}</h2>
                            <span class="na-cn" lang="zh-Hans">@include('news-articles._tokens', ['units' => $card['titleUnits'], 'live' => false])</span>
                            <p>{{ $card['teaser'] }}</p>
                        </a>
                    @endforeach
                </div>

                @if ($pager['pages'] > 1)
                    <nav class="na-pager" aria-label="Pages">
                        @if ($pager['previous'])<a href="{{ $pager['previous'] }}" rel="prev">← Newer</a>@endif
                        <span>Page {{ $pager['page'] }} of {{ $pager['pages'] }}</span>
                        @if ($pager['next'])<a href="{{ $pager['next'] }}" rel="next">Older →</a>@endif
                    </nav>
                @endif
            @elseif ($state === 'no-matches')
                <p class="na-note">No matches. Try another word, or <a href="{{ route('news-articles.index') }}">see all articles</a>.</p>
            @elseif ($state === 'empty')
                <p class="na-note na-note-alone">No articles yet. New articles appear here as soon as they are added.</p>
            @else
                <p class="na-note na-note-alone">The news can’t be opened right now. Please try again in a little while.</p>
            @endif
        </div>
    </div>
</x-public-layout>
