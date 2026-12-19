{{--
    The shelf. Every valid story in the story folder, newest first.

    $state    ok | empty | no-matches | unavailable
    $cards    from StoryPresenter::card()
    $totals   ['stories' => n, 'chapters' => n]   the whole library, not the filtered view
    $lengths  chapter counts that actually occur
    $filters  ['q' => string, 'length' => int|null]
    $pager    ['page', 'pages', 'previous', 'next']

    Cards are plain links: no word lookups inside them.
--}}
@extends('story-library.layout')

@section('title', 'Storybook')

@section('content')
<div class="sl-frame">
    <header class="sl-header">
        @include('story-library._brand', ['href' => route('story-library.index')])
        @if ($state !== 'unavailable')
            <span class="sl-shelfcount">{{ $totals['stories'] }} {{ $totals['stories'] === 1 ? 'story' : 'stories' }} · {{ $totals['chapters'] }} {{ $totals['chapters'] === 1 ? 'chapter' : 'chapters' }}</span>
        @endif
    </header>

    <div class="sl-navhead">
        <h1 class="sl-h1">Storybook</h1>

        @if ($state === 'ok' || $state === 'no-matches')
            <form class="sl-filters" method="GET" action="{{ route('story-library.index') }}" role="search">
                <input type="search" name="q" value="{{ $filters['q'] }}" maxlength="100" aria-label="Search stories" placeholder="Search titles or Chinese text">
                <select name="length" aria-label="Chapter count" onchange="this.form.submit()">
                    <option value="">All lengths</option>
                    @foreach ($lengths as $length)
                        <option value="{{ $length }}" @selected($filters['length'] === $length)>{{ $length }} {{ $length === 1 ? 'chapter' : 'chapters' }}</option>
                    @endforeach
                </select>
                <noscript><button type="submit">Search</button></noscript>
            </form>
        @endif
    </div>

    @if ($state === 'ok')
        <main class="sl-grid">
            @foreach ($cards as $card)
                <a class="sl-card" href="{{ $card['href'] }}">
                    @include('story-library._art', ['picture' => $card['cover'], 'eager' => $loop->index < 3])
                    <div class="sl-meta">{{ $card['date'] }}<span>{{ $card['count'] }} {{ $card['count'] === 1 ? 'chapter' : 'chapters' }}</span></div>
                    <h2>{{ $card['english_title'] }}</h2>
                    <span class="sl-cn" lang="zh-Hans">@include('story-library._tokens', ['units' => $card['titleUnits'], 'live' => false])</span>
                    <p>{{ $card['teaser'] }}</p>
                </a>
            @endforeach
        </main>

        @if ($pager['pages'] > 1)
            <nav class="sl-pager" aria-label="Pages">
                @if ($pager['previous'])<a href="{{ $pager['previous'] }}" rel="prev">← Newer</a>@endif
                <span>Page {{ $pager['page'] }} of {{ $pager['pages'] }}</span>
                @if ($pager['next'])<a href="{{ $pager['next'] }}" rel="next">Older →</a>@endif
            </nav>
        @endif
    @elseif ($state === 'no-matches')
        <main>
            <p class="sl-note">No matches. Try another word or length, or <a href="{{ route('story-library.index') }}">see all stories</a>.</p>
        </main>
    @elseif ($state === 'empty')
        <main>
            <p class="sl-note">No stories yet. New stories appear here as soon as they are added.</p>
        </main>
    @else
        <main>
            <p class="sl-note">The library can’t be opened right now. Please try again in a little while.</p>
        </main>
    @endif

    <footer class="sl-foot">
        <a href="{{ route('characters') }}">← Back to my characters</a>
    </footer>
</div>
@endsection
