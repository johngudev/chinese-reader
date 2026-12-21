{{--
    Print sheets: two US Letter pages per chapter, for every chapter,
    whatever chapter or pinyin setting is on screen. A normal article is
    one chapter, so it prints as two pages.

      Reading             picture, the two featured words, the text in plain characters
      Pinyin and English  the text with full pinyin, then the translation

    A one-chapter article carries its headline once: no chapter title, no
    chapter number, and no repeated title above the translation. A longer
    article prints each chapter with its own title and number.

    Always in the page (hidden on screen), so the browser's own Print
    command works as well as the button. Printing never changes what the
    reader has open.
--}}
@php
    $single = count($article['chapters']) === 1;
@endphp
<div class="na na-print" aria-hidden="true">
    @foreach ($article['chapters'] as $chapter)
        @foreach (['read', 'all'] as $sheet)
            <section class="na-sheet na-sheet-{{ $sheet }}" @if ($sheet === 'all') data-pinyin="all" @endif>
                <div class="na-navhead">
                    <div class="na-h1">{{ $article['english_title'] }}<span class="na-h1-zh na-cn" lang="zh-Hans">@include('news-articles._tokens', ['units' => $article['titleUnits'], 'live' => false])</span></div>
                    @unless ($single)
                        <div class="na-h2 na-cn" lang="zh-Hans">@include('news-articles._tokens', ['units' => $chapter['titleUnits'], 'live' => false])</div>
                    @endunless
                </div>

                <div class="na-k">{{ $article['date'] }} &nbsp; / &nbsp; @unless ($single)Chapter {{ sprintf('%02d', $chapter['number']) }} &nbsp; / &nbsp; @endunless{{ $sheet === 'all' ? 'Pinyin and English' : 'Reading' }}</div>

                @if ($sheet === 'read')
                    @include('news-articles._art', ['picture' => $chapter['picture'], 'eager' => true])
                    @include('news-articles._notes', ['notes' => $chapter['notes'], 'live' => false])
                @endif

                <div class="na-text na-cn" lang="zh-Hans">
                    @foreach ($chapter['lines'] as $line)
                        <div class="na-row">@include('news-articles._tokens', ['units' => $line, 'live' => false])</div>
                    @endforeach
                </div>

                @if ($sheet === 'all')
                    <div class="na-trans" lang="en">@unless ($single)<strong>{{ $chapter['english_title'] }}</strong>
@endunless{{ $chapter['translation'] }}</div>
                @endif
            </section>
        @endforeach
    @endforeach
</div>
