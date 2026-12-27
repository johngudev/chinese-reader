{{--
    Print sheets: two US Letter pages per chapter, for every chapter,
    whatever chapter or pinyin setting is on screen.

      Reading             picture, the authored notes, the passage in plain characters
      Pinyin and English  the passage with full pinyin, then the translation

    For a signed-in reader ($known is set) the words that are new to them are
    red on both, and have pinyin on the Reading sheet too. With pinyin off,
    the Reading sheet prints plain (fitSheets() in _script).

    Always in the page (hidden on screen), so the browser's own Print
    command works as well as the button. Printing never changes what the
    reader has open.
--}}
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
                @endif
            </section>
        @endforeach
    @endforeach
</div>
