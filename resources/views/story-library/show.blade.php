{{--
    The reader: one book, one chapter on screen at a time.

    Public, and open to search engines.

    Sits inside the app's own layout, under its nav bar. There is no page
    header bar here (the shelf has one): on a phone that space is better
    spent on the story.

    $book      from StoryPresenter::book()
    $shelfUrl  the shelf, with the filters the reader came from
    $known     the reader's known words, word => true; null for a visitor.
               Read by _tokens, which marks every other word as new
    $mode      the pinyin the page opens with: "new" = on the words the
               reader does not know, "none" = nowhere (visitors)

    Every chapter is already in the page, so the chapter buttons,
    Back / Next and the arrow keys never ask the server for anything.
    Alpine only keeps the small state (chapter, pinyin, translation,
    selected word); all story text is written out here by Blade, escaped.
--}}
@php
    $chapters = $book['chapters'];
    $count    = count($chapters);
@endphp

<x-public-layout :title="$book['english_title']">
<x-slot name="meta">
    <meta name="description" content="{{ $book['teaser'] }}">
    {{-- One address per story, whatever shelf filters came along in the link. --}}
    <link rel="canonical" href="{{ route('story-library.show', ['slug' => $book['slug']]) }}">
    @include('story-library._styles')
</x-slot>

<div class="sl sl-page"
     x-data="storyLibraryReader({{ Illuminate\Support\Js::from(['count' => $count, 'mode' => $mode, 'remember' => $known !== null, 'read' => (bool) $read, 'readUrl' => $read === null ? null : route('story-library.read', ['slug' => $book['slug']])]) }})"
     data-pinyin="{{ $mode }}" :data-pinyin="mode"
     @keydown.window="onKey($event)" @click.window="onClick($event)">

    {{-- Same place and wording pattern as "← All articles" on an article page. --}}
    <div class="sl-crumbs">
        <a href="{{ $shelfUrl }}">← Stories</a>
        <button type="button" @click="print()">Print / Save PDF</button>
    </div>

    <div class="sl-frame">
    <div class="sl-navhead sl-booktop">
        <h1 class="sl-h1">{{ $book['english_title'] }}<span class="sl-h1-zh sl-cn" lang="zh-Hans">@include('story-library._tokens', ['units' => $book['titleUnits'], 'live' => true])</span></h1>
    </div>

    <div class="sl-spread">
        <aside>
            @foreach ($chapters as $i => $chapter)
                <div x-show="chapter === {{ $i }}" @if ($i > 0) style="display: none" @endif>
                    @include('story-library._art', ['picture' => $chapter['picture'], 'eager' => true])
                    @include('story-library._notes', ['notes' => $chapter['notes'], 'live' => true])
                </div>
            @endforeach
            <p class="sl-hint">Tap any word for its meaning.</p>
        </aside>

        <article>
            <div class="sl-controls">
                @foreach ($chapters as $i => $chapter)
                    <h2 class="sl-h2 sl-cn" lang="zh-Hans" x-show="chapter === {{ $i }}" @if ($i > 0) style="display: none" @endif>@include('story-library._tokens', ['units' => $chapter['titleUnits'], 'live' => true])</h2>
                @endforeach

                {{-- Pinyin. On a wide screen it sits in the top right corner of the
                     card (see _styles); on a phone it stays here, above the text. --}}
                @if ($known !== null)
                    <div class="sl-pick" role="radiogroup" aria-labelledby="sl-pick-label">
                        <span id="sl-pick-label">Pinyin</span>
                        <div class="sl-pick-track">
                            @foreach (['none' => 'Off', 'new' => 'New', 'all' => 'All'] as $value => $label)
                                <label title="{{ ['none' => 'No pinyin', 'new' => 'Pinyin on words you don’t know yet', 'all' => 'Pinyin on every word'][$value] }}">
                                    <input type="radio" name="pinyin" value="{{ $value }}" x-model="mode" @checked($value === $mode)><span>{{ $label }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                @else
                    {{-- A visitor has no known words, so only on or off: the
                         same switch as on the generated texts. --}}
                    <label class="sl-switch">Pinyin
                        <input type="checkbox" role="switch" @change="mode = $event.target.checked ? 'all' : 'none'">
                        <span aria-hidden="true"></span>
                    </label>
                @endif
            </div>

            @foreach ($chapters as $i => $chapter)
                <div class="sl-story sl-cn" lang="zh-Hans" x-show="chapter === {{ $i }}" @if ($i > 0) style="display: none" @endif>
                    @foreach ($chapter['lines'] as $line)
                        <div class="sl-row">@include('story-library._tokens', ['units' => $line, 'live' => true])</div>
                    @endforeach
                </div>
            @endforeach

            <div class="sl-end">
                <button type="button" @click="toggleTranslation()" :aria-expanded="showTranslation" aria-expanded="false" aria-controls="sl-translation">Translation</button>

                {{-- A story with one chapter has no chapter buttons. On the last
                     chapter a signed-in reader gets "Mark as read" in place of
                     Next; a visitor gets Restart. --}}
                @if ($count > 1 || $read !== null)
                    <div class="sl-turn">
                        @if ($count > 1)
                            <nav class="sl-chapters" aria-label="Chapters">
                                <span class="sl-k" aria-hidden="true">Chapter</span>
                                @foreach ($chapters as $i => $chapter)
                                    <button type="button" @click="go({{ $i }})"
                                            :aria-current="chapter === {{ $i }} ? 'step' : false" @if ($i === 0) aria-current="step" @endif
                                            aria-label="Chapter {{ $chapter['number'] }}: {{ $chapter['english_title'] }}"
                                            title="{{ $chapter['english_title'] }}">{{ $chapter['number'] }}</button>
                                @endforeach
                            </nav>
                            <button type="button" class="sl-primary" @click="next()" @if ($read !== null) x-show="chapter < count - 1" @endif x-text="chapter === count - 1 ? 'Restart ↺' : 'Next →'">Next →</button>
                        @endif

                        @if ($read !== null)
                            <span class="sl-readbox" x-show="chapter === count - 1" @if ($count > 1) style="display: none" @endif>
                                <button type="button" class="sl-primary" x-show="!read" @click="setRead(true)" @if ($read) style="display: none" @endif>Mark as read</button>
                                <span x-show="read" @if (! $read) style="display: none" @endif><b>✓ Read</b> <button type="button" class="sl-undo" @click="setRead(false)">Undo</button></span>
                            </span>
                        @endif
                    </div>
                @endif
            </div>

            <p class="sl-failed" x-show="readFailed" style="display: none" role="alert">That wasn’t saved. Please try again.</p>

            <div id="sl-translation">
                @foreach ($chapters as $i => $chapter)
                    <div class="sl-trans" lang="en" x-show="showTranslation && chapter === {{ $i }}" style="display: none">{{ $chapter['translation'] }}</div>
                @endforeach
            </div>
        </article>
    </div>
    </div>

    {{-- The same way back again at the end of the story, on the side where
         Next and "Mark as read" are, so nobody has to scroll up to leave. --}}
    <div class="sl-crumbs sl-crumbs-end">
        <a href="{{ $shelfUrl }}">← Stories</a>
    </div>

    @include('story-library._definition')

    <p class="sl-sr" aria-live="polite" x-text="announcement"></p>
</div>

@include('story-library._print', ['book' => $book])
@include('story-library._script')
</x-public-layout>
