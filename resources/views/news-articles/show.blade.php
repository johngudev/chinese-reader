{{--
    The News reader: one article.

    Public, and open to search engines.

    Sits inside the app's own layout, under its nav bar. There is no page
    header bar here (the shelf has one): on a phone that space is better
    spent on the article.

    $article   from ArticlePresenter::article()
    $shelfUrl  the shelf, with the filters the reader came from
    $modes     pinyin choices for the selector, value => label
    $mode      the choice the page opens with

    An article is normally ONE chapter. Then the headline is shown once
    (the chapter's own title repeats it, so it is left out) and there are
    no chapter numbers, no Back / Next / Restart.

    An occasional longer article has several chapters. It then reads like
    a book: chapter buttons, each chapter's own title and picture, Back /
    Next and the arrow keys. Every chapter is already in the page, so
    turning one never asks the server for anything.

    Alpine only keeps the small state (chapter, pinyin, translation,
    selected word); all article text is written out here by Blade, escaped.
--}}
@php
    $chapters = $article['chapters'];
    $count    = count($chapters);
    $single   = $count === 1;
@endphp

<x-public-layout :title="$article['english_title']">
<x-slot name="meta">
    <meta name="description" content="{{ $article['teaser'] }}">
    {{-- One address per article, whatever shelf filters came along in the link. --}}
    <link rel="canonical" href="{{ route('news-articles.show', ['slug' => $article['slug']]) }}">
    @include('news-articles._styles')
</x-slot>

<div class="na na-page"
     x-data="newsArticleReader({{ Illuminate\Support\Js::from(['count' => $count, 'mode' => $mode]) }})"
     data-pinyin="{{ $mode }}" :data-pinyin="mode"
     @keydown.window="onKey($event)" @click.window="onClick($event)">

    <div class="na-crumbs">
        <a href="{{ $shelfUrl }}">← All articles</a>
        <button type="button" @click="print()">Print / Save PDF</button>
    </div>

    <div class="na-frame">
    <div class="na-navhead">
        <div class="na-headline">
            <h1 class="na-h1">{{ $article['english_title'] }}<span class="na-h1-zh na-cn" lang="zh-Hans">@include('news-articles._tokens', ['units' => $article['titleUnits'], 'live' => true])</span></h1>
            <time class="na-date" datetime="{{ $article['isoDate'] }}">{{ $article['date'] }}</time>
        </div>

        @unless ($single)
            <nav class="na-chapters" aria-label="Chapters">
                <span class="na-k" aria-hidden="true">Chapter</span>
                @foreach ($chapters as $i => $chapter)
                    <button type="button" @click="go({{ $i }})"
                            :aria-current="chapter === {{ $i }} ? 'step' : false" @if ($i === 0) aria-current="step" @endif
                            aria-label="Chapter {{ $chapter['number'] }}: {{ $chapter['english_title'] }}"
                            title="{{ $chapter['english_title'] }}">{{ $chapter['number'] }}</button>
                @endforeach
            </nav>
        @endunless
    </div>

    <div class="na-spread">
        <aside>
            @foreach ($chapters as $i => $chapter)
                <div x-show="chapter === {{ $i }}" @if ($i > 0) style="display: none" @endif>
                    @include('news-articles._art', ['picture' => $chapter['picture'], 'eager' => true])
                    @include('news-articles._notes', ['notes' => $chapter['notes'], 'live' => true])
                </div>
            @endforeach
            <p class="na-hint">Tap any word for its meaning.</p>
        </aside>

        <article>
            <div class="na-controls @if ($single) na-controls-solo @endif">
                @unless ($single)
                    @foreach ($chapters as $i => $chapter)
                        <h2 class="na-h2 na-cn" lang="zh-Hans" x-show="chapter === {{ $i }}" @if ($i > 0) style="display: none" @endif>@include('news-articles._tokens', ['units' => $chapter['titleUnits'], 'live' => true])</h2>
                    @endforeach
                @endunless

                <label class="na-tools">Pinyin
                    <select x-model="mode" aria-label="Pinyin">
                        @foreach ($modes as $value => $label)
                            <option value="{{ $value }}" @selected($value === $mode)>{{ $label }}</option>
                        @endforeach
                    </select>
                </label>
            </div>

            @foreach ($chapters as $i => $chapter)
                <div class="na-text na-cn" lang="zh-Hans" x-show="chapter === {{ $i }}" @if ($i > 0) style="display: none" @endif>
                    @foreach ($chapter['lines'] as $line)
                        <div class="na-row">@include('news-articles._tokens', ['units' => $line, 'live' => true])</div>
                    @endforeach
                </div>
            @endforeach

            <div class="na-end">
                @unless ($single)
                    <button type="button" @click="go(chapter - 1)" :disabled="chapter === 0" disabled>← Back</button>
                @endunless
                <button type="button" @click="toggleTranslation()" :aria-expanded="showTranslation" aria-expanded="false" aria-controls="na-translation">Translation</button>
                @unless ($single)
                    <button type="button" class="na-primary" @click="next()" x-text="chapter === count - 1 ? 'Restart ↺' : 'Next →'">Next →</button>
                @endunless
            </div>

            <div id="na-translation">
                @foreach ($chapters as $i => $chapter)
                    <div class="na-trans" lang="en" x-show="showTranslation && chapter === {{ $i }}" style="display: none">{{ $chapter['translation'] }}</div>
                @endforeach
            </div>
        </article>
    </div>
    </div>

    @include('news-articles._definition')

    <p class="na-sr" aria-live="polite" x-text="announcement"></p>
</div>

@include('news-articles._print', ['article' => $article])
@include('news-articles._script')
</x-public-layout>
