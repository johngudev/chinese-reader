{{--
    Print sheets: two US Letter pages per chapter, for every chapter,
    whatever chapter or pinyin setting is on screen.

      Reading             picture, the authored notes, the passage in plain characters
      Pinyin and English  the passage with full pinyin, then the translation

    For a signed-in reader ($known is set) the words that are new to them are
    red on both, and have pinyin on the Reading sheet too. The second sheet
    ends with a list of those words; fitSheets() in _script leaves the list
    out when there is no room for it. With pinyin set to Hidden, the Reading
    sheet prints plain (also fitSheets()).

    Always in the page (hidden on screen), so the browser's own Print
    command works as well as the button. Printing never changes what the
    reader has open.
--}}
@php
    // More new words than this is most of the chapter: no list then.
    $longestList = 24;
@endphp
<div class="sl sl-print" aria-hidden="true">
    @foreach ($book['chapters'] as $chapter)
        @foreach (['read', 'all'] as $sheet)
            <section class="sl-sheet sl-sheet-{{ $sheet }}" data-pinyin="{{ $sheet === 'all' ? 'all' : ($known === null ? 'none' : 'new') }}">
                <div class="sl-navhead">
                    <div class="sl-h1">{{ $book['english_title'] }}<span class="sl-h1-zh sl-cn" lang="zh-Hans">@include('story-library._tokens', ['units' => $book['titleUnits'], 'live' => false, 'mark' => true])</span></div>
                    <div class="sl-h2 sl-cn" lang="zh-Hans">@include('story-library._tokens', ['units' => $chapter['titleUnits'], 'live' => false, 'mark' => true])</div>
                </div>

                <div class="sl-k">Chapter {{ sprintf('%02d', $chapter['number']) }} &nbsp; / &nbsp; {{ $sheet === 'all' ? 'Pinyin and English' : 'Reading' }}</div>

                @if ($sheet === 'read')
                    @include('story-library._art', ['picture' => $chapter['picture'], 'eager' => true])
                    @include('story-library._notes', ['notes' => $chapter['notes'], 'live' => false, 'mark' => true])
                @endif

                <div class="sl-story sl-cn" lang="zh-Hans">
                    @foreach ($chapter['lines'] as $line)
                        <div class="sl-row">@include('story-library._tokens', ['units' => $line, 'live' => false, 'mark' => true])</div>
                    @endforeach
                </div>

                @if ($sheet === 'all')
                    <div class="sl-trans" lang="en"><strong>{{ $chapter['english_title'] }}</strong>
{{ $chapter['translation'] }}</div>

                    @php
                        $newWords = [];
                        foreach ($known === null ? [] : $chapter['lines'] as $line) {
                            foreach (array_merge(...$line) as $part) {
                                if ($part['kind'] === 'word' && ! isset($known[$part['text']])) {
                                    $newWords[$part['text']] ??= $part;   // once, as it is first used
                                }
                            }
                        }
                    @endphp
                    @if ($newWords !== [] && count($newWords) <= $longestList)
                        <div class="sl-newlist">
                            <div class="sl-k">Your new words</div>
                            <div class="sl-newlist-body">
                                @foreach ($newWords as $part)
                                    <div><b class="sl-cn" lang="zh-Hans">{{ $part['text'] }}</b> <span>{{ $part['py'] }}</span> {{ $part['gloss'] }}</div>
                                @endforeach
                            </div>
                        </div>
                    @endif
                @endif
            </section>
        @endforeach
    @endforeach
</div>
