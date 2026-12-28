{{--
    The definition panel: the tapped word as it is used in that spot --
    its spelling, full pinyin and meaning -- whatever the pinyin setting.
    Closed with the × button, Escape or a click anywhere else.

    A signed-in reader ($known is set) also gets a row to put the word on
    their known or learning list. A known word says so and the panel is
    green. Any other word shows both buttons: the page does not know which
    of them are on the learning list, so "Learning" shows only right after
    the word was put there. See mark() in _script.

    The parts of the row are shown and hidden, never removed: onClick()
    looks for the panel around the button that was pressed.
--}}
<div class="sl-def" x-ref="def" x-show="def" x-cloak tabindex="-1" role="group" aria-label="Word" @if ($known !== null) :data-known="def && def.known ? '' : false" @endif>
    <button type="button" aria-label="Close" @click.stop="closeDef()">×</button>
    <div class="sl-def-text" role="status" aria-live="polite">
        <b class="sl-cn" lang="zh-Hans" x-text="def ? def.text : ''"></b><span class="sl-pron" x-text="def ? def.py : ''"></span>
        <div x-text="def ? def.gloss : ''"></div>
    </div>

    @if ($known !== null)
        <div class="sl-mark">
            <span class="sl-mark-known" x-show="def && def.known"><i aria-hidden="true"><svg fill="none" viewBox="0 0 24 24" stroke-width="4" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" /></svg></i>Known</span>
            <span class="sl-mark-learning" x-show="def && def.learning"><i aria-hidden="true"></i>Learning</span>
            @foreach (['learning' => 'Learning', 'known' => 'Known'] as $status => $label)
                <button type="button" aria-label="Mark as {{ $status }}" x-show="def && ! def.{{ $status }}" @click="mark('{{ $status }}')"><svg fill="none" viewBox="0 0 24 24" stroke-width="1.7" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v6m3-3H9m12 0a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>{{ $label }}</button>
            @endforeach
        </div>
    @elseif (auth()->check())
        {{-- Signed in, but the free trial is over. --}}
        <div class="sl-mark"><a href="{{ route('premium') }}">Track words with Premium</a></div>
    @endif
</div>
