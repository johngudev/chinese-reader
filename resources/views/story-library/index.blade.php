{{--
    The shelf. One HSK level or a numbered textbook collection.

    $state    ok | empty | no-matches | all-read | unavailable
    $cards    from StoryPresenter::card(), plus 'read' (marked as read by this reader)
    $totals   ['stories' => n, 'chapters' => n]   the whole library, not the filtered view
    $levels   the HSK links: ['level', 'label', 'url' (null = coming soon), 'active']
    $collections  textbook links: ['label', 'url', 'active']
    $shelfLabel   the current level or collection name
    $read     the "Show read stories" button: ['count' (on this shelf), 'url'], or null = no button
    $filters  ['hsk' => ?int, 'collection' => ?string, 'q' => string, 'read' => bool (read stories are shown)]
    $pager    ['page', 'pages', 'previous', 'next']

    Public, and open to search engines. Sits inside the app's own layout:
    its nav bar on top (guests get the Home / Stories / Log in bar) and its
    page header ("中文 · English", like every other page). Cards are plain
    links: no word lookups inside them.
--}}
@php
    $isCollection = $filters['collection'] !== null;
    $shelfQuery = $isCollection ? ['collection' => $filters['collection']] : ['hsk' => $filters['hsk']];
@endphp
<x-public-layout title="Storybook">
    <x-slot name="meta">
        <meta name="description" content="Short illustrated stories in Chinese for learners, with pinyin, word meanings and English translation. Free to read.">
        @if ($filters['q'] !== '')
            {{-- A search or filter result is a view of the shelf, not a page of its own. --}}
            <meta name="robots" content="noindex, follow">
        @else
            <link rel="canonical" href="{{ route('story-library.index', $shelfQuery + ($pager['page'] > 1 ? ['page' => $pager['page']] : [])) }}">
        @endif
        @include('story-library._styles')
    </x-slot>

    <x-slot name="header">
        <div class="flex items-center justify-between gap-4">
            <h2 class="text-xl font-semibold leading-tight text-gray-800">故事书 · Storybook</h2>
            @if ($state !== 'unavailable')
                <span class="text-sm text-gray-500">{{ $totals['stories'] }} {{ $totals['stories'] === 1 ? 'story' : 'stories' }} · {{ $totals['chapters'] }} {{ $totals['chapters'] === 1 ? 'chapter' : 'chapters' }}</span>
            @endif
        </div>
    </x-slot>

    <div class="sl sl-page">
        <div class="sl-frame">
            @if (in_array($state, ['ok', 'no-matches', 'all-read'], true))
                <div class="sl-navhead">
                    <div class="sl-shelves">
                        <div class="sl-levels">
                            <nav aria-label="HSK level">
                                @foreach ($levels as $level)
                                    @if ($level['url'] !== null)
                                        {{-- A click also saves the level as this reader's own (savePreference: public-layout). --}}
                                        <a href="{{ $level['url'] }}" @auth onclick="savePreference('story_hsk_level', {{ $level['level'] }})" @endauth @if ($level['active']) aria-current="page" @endif>{{ $level['label'] }}</a>
                                    @else
                                        {{-- A button, so a tap or the Tab key brings up the note too. --}}
                                        <button type="button" aria-disabled="true" aria-label="{{ $level['label'] }}, coming soon" data-soon="Coming Soon!">{{ $level['label'] }}</button>
                                    @endif
                                @endforeach
                            </nav>
                            @if ($read !== null)
                                <a href="{{ $read['url'] }}" class="sl-readtoggle" @if ($filters['read']) data-on @endif>{{ $filters['read'] ? '✓ Showing read stories' : 'Show read stories' }}</a>
                            @endif
                        </div>
                        @if ($collections)
                            <div class="sl-levels">
                                <span class="sl-k" id="sl-collections">Textbook collections</span>
                                <nav aria-labelledby="sl-collections">
                                    @foreach ($collections as $collection)
                                        <a href="{{ $collection['url'] }}" @if ($collection['active']) aria-current="page" @endif>{{ $collection['label'] }}</a>
                                    @endforeach
                                </nav>
                            </div>
                        @endif
                    </div>
                    <form class="sl-filters" method="GET" action="{{ route('story-library.index') }}" role="search">
                        @foreach ($shelfQuery as $key => $value)
                            <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                        @endforeach
                        @if ($filters['read'])<input type="hidden" name="read" value="1">@endif
                        <input type="search" name="q" value="{{ $filters['q'] }}" maxlength="100" aria-label="Search stories" placeholder="Search titles or Chinese text">
                        <noscript><button type="submit">Search</button></noscript>
                    </form>
                </div>
            @endif

            @if ($state === 'ok')
                <div class="sl-grid">
                    @foreach ($cards as $card)
                        <a class="sl-card @if ($card['read']) is-read @endif" href="{{ $card['href'] }}">
                            @include('story-library._art', ['picture' => $card['cover'], 'eager' => $loop->index < 3])
                            <div class="sl-meta">{{ $card['date'] }}<span>@if ($card['read'])<b>✓ Read</b> · @endif @if ($card['hsk_level'] !== null)HSK {{ $card['hsk_level'] }} · @endif{{ $card['count'] }} {{ $card['count'] === 1 ? 'chapter' : 'chapters' }}</span></div>
                            <h2>{{ $card['english_title'] }}</h2>
                            <span class="sl-cn" lang="zh-Hans">@include('story-library._tokens', ['units' => $card['titleUnits'], 'live' => false])</span>
                            <p>{{ $card['teaser'] }}</p>
                        </a>
                    @endforeach
                </div>

                @if ($pager['pages'] > 1)
                    <nav class="sl-pager" aria-label="Pages">
                        @if ($pager['previous'])<a href="{{ $pager['previous'] }}" rel="prev">← {{ $isCollection ? 'Previous' : 'Newer' }}</a>@endif
                        <span>Page {{ $pager['page'] }} of {{ $pager['pages'] }}</span>
                        @if ($pager['next'])<a href="{{ $pager['next'] }}" rel="next">{{ $isCollection ? 'Next' : 'Older' }} →</a>@endif
                    </nav>
                @endif
            @elseif ($state === 'no-matches')
                @if ($filters['q'] === '')
                    <p class="sl-note">No {{ $shelfLabel }} stories yet. Try another level.</p>
                @else
                    <p class="sl-note">No matches in {{ $shelfLabel }}. Try another search, or <a href="{{ route('story-library.index', $shelfQuery) }}">see all {{ $shelfLabel }} stories</a>.</p>
                @endif
            @elseif ($state === 'all-read')
                {{-- The first open level after this one, if there is one. --}}
                @php($next = $isCollection ? null : collect($levels)->first(fn ($level) => $level['url'] !== null && $level['level'] > $filters['hsk']))
                <p class="sl-note">You’ve read {{ $read['count'] === 1 ? 'the only' : 'all '.$read['count'] }} {{ $shelfLabel }} {{ $read['count'] === 1 ? 'story' : 'stories' }}. @if ($next)Try <a href="{{ $next['url'] }}">{{ $next['label'] }}</a>, or <a href="{{ $read['url'] }}">show read stories</a>.@else<a href="{{ $read['url'] }}">Show read stories</a>@endif</p>
            @elseif ($state === 'empty')
                <p class="sl-note sl-note-alone">No stories yet. New stories appear here as soon as they are added.</p>
            @else
                <p class="sl-note sl-note-alone">The library can’t be opened right now. Please try again in a little while.</p>
            @endif
        </div>
    </div>
</x-public-layout>
