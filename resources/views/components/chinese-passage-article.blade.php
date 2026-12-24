@props(['story','definitions','chinese','english','savedWords' => [], 'textId' => null, 'isOwner' => false, 'marksNew' => false])

{{-- $marksNew: the words carry new_character_flag for this reader's own list
     of known words. Then new words are red and the pinyin switch has three
     parts, as in the stories. --}}

@if(!empty($definitions))
<script>
    const definitions = @json($definitions);
</script>
@endif

{{-- Reading area --}}
<article data-pinyin="{{ $marksNew ? 'new' : 'none' }}" class="px-8 py-10 sm:px-12 sm:py-14 bg-white relative">

    {{-- Pinyin switch, and Print for premium (top right) --}}
    <div class="absolute top-8 right-4 sm:right-8 flex items-center gap-4">
        @if($marksNew)
            <div class="pinyin-control pinyin-pick" role="radiogroup" aria-labelledby="pinyin-pick-label">
                <span id="pinyin-pick-label">Pinyin</span>
                <div class="pinyin-pick-track">
                    @foreach (['none' => ['Off', 'No pinyin'], 'new' => ['New', 'Pinyin on words you don’t know yet'], 'all' => ['All', 'Pinyin on every word']] as $value => [$label, $title])
                        <label title="{{ $title }}"><input type="radio" name="pinyin" value="{{ $value }}" @checked($value === 'new')><span>{{ $label }}</span></label>
                    @endforeach
                </div>
            </div>
        @else
            {{-- No list of known words here, so only on or off. --}}
            <label class="pinyin-control inline-flex cursor-pointer select-none items-center gap-3">
                <span class="text-[11px] font-semibold uppercase tracking-[0.18em] text-gray-500">Pinyin</span>
                <span class="relative inline-block h-6 w-11">
                    <input type="checkbox" id="pinyin-toggle" class="peer sr-only">
                    <span class="absolute inset-0 rounded-full bg-gray-300 transition-colors duration-200 peer-checked:bg-seal"></span>
                    <span class="absolute left-0.5 top-0.5 h-5 w-5 rounded-full bg-white shadow transition-transform duration-200 peer-checked:translate-x-5"></span>
                </span>
            </label>
        @endif

        @if(auth()->check() && auth()->user()->isPremium())
        {{-- Print / Download --}}
        <button type="button" onclick="window.print()" aria-label="Print or download"
            class="no-print inline-flex h-8 w-8 items-center justify-center rounded-full text-gray-500 transition hover:bg-gray-100 hover:text-seal">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                stroke-width="1.6" stroke="currentColor" class="h-5 w-5">
                <path stroke-linecap="round" stroke-linejoin="round"
                    d="M6.72 13.829c-.24.03-.48.062-.72.096m.72-.096a42.4 42.4 0 0 1 10.56 0m-10.56 0L6.34 18m10.94-4.171c.24.03.48.062.72.096m-.72-.096L17.66 18m0 0 .229 2.523a1.125 1.125 0 0 1-1.12 1.227H7.231c-.662 0-1.18-.568-1.12-1.227L6.34 18m11.318 0h1.091A2.25 2.25 0 0 0 21 15.75V9.456c0-1.081-.768-2.015-1.837-2.175a48 48 0 0 0-1.913-.247M6.34 18H5.25A2.25 2.25 0 0 1 3 15.75V9.456c0-1.081.768-2.015 1.837-2.175a48 48 0 0 1 1.913-.247m10.5 0a48.5 48.5 0 0 0-10.5 0m10.5 0V3.375c0-.621-.504-1.125-1.125-1.125h-8.25c-.621 0-1.125.504-1.125 1.125v3.659M18 10.5h.008v.008H18V10.5Z" />
            </svg>
        </button>

        {{-- Styling --}}
        <style media="print">
            @page { margin: 0.2cm 0.5cm; }

            /* hide chrome + interactive bits */
            nav, header, .no-print,
            .pinyin-control,
            #word-tooltip { display: none !important; }

            /* the passage itself */
            article { box-shadow: none !important; }
            #generated-chinese-passage {
                font-family: 'Noto Serif SC', serif;
                font-size: 18px;
                line-height: 2.1;
            }
        </style>
        @endif
    </div>

    <p id="generated-chinese-passage" class="whitespace-pre-line text-3xl leading-loose tracking-wide text-gray-900 mt-4 mb-8"
        style="font-family: 'Noto Serif SC', 'Songti SC', serif;">
        {{ $chinese }}
    </p>
        <hr>
    <p class="whitespace-pre-line text-2xl leading-loose tracking-wide text-gray-900"
    style="font-family: 'Noto Serif SC', 'Songti SC', serif;">
    {{ $english }}
    </p>
    

    <script>
    document.addEventListener('DOMContentLoaded', () => {
        const article = document.getElementById('generated-chinese-passage').closest('article');
        const toggle  = document.getElementById('pinyin-toggle');

        // On / off
        toggle?.addEventListener('change', () => {
            article.dataset.pinyin = toggle.checked ? 'all' : 'none';
        });

        // Off / New / All. The choice is shared with the stories and kept in
        // the browser; storage can be blocked (private windows).
        const KEY   = 'stories.pinyin';
        const parts = [...article.querySelectorAll('input[name="pinyin"]')];
        if (!parts.length) return;

        let kept = null;
        try { kept = localStorage.getItem(KEY); } catch (e) { /* not kept */ }
        const start = parts.find(part => part.value === kept) ?? parts.find(part => part.value === 'new');
        start.checked = true;
        article.dataset.pinyin = start.value;

        parts.forEach(part => part.addEventListener('change', () => {
            article.dataset.pinyin = part.value;
            try { localStorage.setItem(KEY, part.value); } catch (e) { /* not kept */ }
        }));
    });
    </script>
</article>

<style>
    /* whole-word hover highlight + pointer */
    #generated-chinese-passage .word {
        display: inline-block;              /* forces word to not do line break */
        position: relative;                 /* ← anchors the pinyin above this word */
        border-radius: 4px;
        padding: 0 1px;
        transition: background-color 0.12s ease;
    }
    /* words the reader does not know: red, as in the stories. Plain while
       pinyin is off. */
    article:not([data-pinyin="none"]) #generated-chinese-passage .word.is-new,
    article:not([data-pinyin="none"]) #generated-chinese-passage .word.is-new::before {
        color: #b6201b;
    }
    #generated-chinese-passage .word:hover {
        background-color: rgba(192, 57, 43, 0.12);
        cursor: pointer;
    }

    /* tooltip */
    #word-tooltip {
        position: absolute;
        z-index: 60;
        max-width: 280px;
        display: none;
        background: #1f2430;
        color: #fff;
        padding: 10px 13px;
        border-radius: 12px;
        box-shadow: 0 8px 28px rgba(0, 0, 0, 0.22);
        font-family: 'Inter', -apple-system, sans-serif;
        font-size: 14px;
        line-height: 1.45;
    }
    #word-tooltip .tip-word {
        font-family: 'Noto Serif SC', serif;
        font-size: 20px;
        font-weight: 600;
        margin-bottom: 2px;
    }
    #word-tooltip .tip-pinyin  { color: #f3a39b; }
    #word-tooltip .tip-english { color: #e5e7eb; margin-bottom: 8px; }
    #word-tooltip .tip-english:last-child { margin-bottom: 0; }
    #word-tooltip .tip-note {
        margin-top: 0;                            /* .tip-english above already gives 8px */
        padding-top: 8px;
        border-top: 1px solid rgba(255, 255, 255, 0.14);
        color: #e8c46a;                           /* same honey accent as the hover bubble */
        font-size: 12px;
        line-height: 1.4;
    }

    /* word-level pinyin, shown by data-pinyin on <article>: none, new or all */
    #generated-chinese-passage .word::before {
        content: attr(data-pinyin);
        position: absolute;
        bottom: 100%;
        left: 50%;
        transform: translate(-50%, 0.75rem);
        font-size: 0.4375em;
        color: #6b6358;
        font-family: 'Inter', -apple-system, sans-serif;
        line-height: 1;
        white-space: nowrap;
        user-select: none;
        -webkit-user-select: none;
        pointer-events: none;
    }
    article[data-pinyin="none"] #generated-chinese-passage .word::before,
    article[data-pinyin="new"] #generated-chinese-passage .word:not(.is-new)::before {
        display: none;
    }

    /* Off / New / All, the same switch as in the stories (story-library/_styles) */
    .pinyin-pick { display: flex; align-items: center; gap: 12px; font-size: 11px; font-weight: 600; letter-spacing: .18em; text-transform: uppercase; color: #6b7280; }
    .pinyin-pick-track { position: relative; display: grid; grid-template-columns: repeat(3, 46px); height: 30px; padding: 3px; border-radius: 15px; background: #e9eaec; }
    .pinyin-pick-track::before { content: ""; position: absolute; top: 3px; left: 3px; width: 46px; height: 24px; border-radius: 12px; background: #c0392b; transition: transform .2s, background-color .2s; }
    article[data-pinyin="none"] .pinyin-pick-track::before { background: #6b7280; }
    article[data-pinyin="new"] .pinyin-pick-track::before { transform: translateX(46px); }
    article[data-pinyin="all"] .pinyin-pick-track::before { transform: translateX(92px); }
    .pinyin-pick-track label { position: relative; display: block; cursor: pointer; }
    .pinyin-pick-track input { position: absolute; width: 1px; height: 1px; opacity: 0; }
    .pinyin-pick-track span { display: grid; place-items: center; height: 24px; border-radius: 12px; font-size: 12.5px; letter-spacing: 0; text-transform: none; color: #4b5563; transition: color .2s; }
    .pinyin-pick-track input:checked + span { color: #fff; }
    .pinyin-pick-track input:focus-visible + span { outline: 2px solid #29665c; outline-offset: 3px; }

    /* room between the switch and the pinyin of the first line */
    @media screen {
        article:has(.pinyin-pick) #generated-chinese-passage { margin-top: 2.25rem; }
    }

</style>

@if(!empty($definitions))
<script>
document.addEventListener('DOMContentLoaded', () => {
    const passage = document.getElementById('generated-chinese-passage');

    // 1) Render the passage as word spans from `definitions`.
    //    Each word sits in a nowrap wrapper; trailing punctuation glues to
    //    the wrapper (so it can't orphan at a line start) but stays OUTSIDE
    //    the clickable .word span. English/Latin text stands alone as plain
    //    non-clickable text.
    passage.innerHTML = '';
    let lastUnit = null;
    definitions.forEach((token, i) => {
        if (token.entries && token.entries.length) {
            const unit = document.createElement('span');
            unit.style.cssText = 'display:inline-block;white-space:nowrap';
            const span = document.createElement('span');
            span.className = 'word';
            if (token.new_character_flag) span.classList.add('is-new');
            span.dataset.i = i;
            span.dataset.pinyin = token.entries[0].pinyin;
            span.textContent = token.word;
            unit.appendChild(span);
            passage.appendChild(unit);
            lastUnit = unit;
        } else {
            // may contain newlines; keep the \n delimiters as their own parts:
            token.word.split(/(\r\n|\r|\n)/).forEach(part => {
                if (part === '') return;
                if (/[\r\n]/.test(part)) {
                    passage.appendChild(document.createElement('br')); // real line break
                    lastUnit = null;                                   // break the glue chain
                } else if (/[A-Za-z0-9]/.test(part) || !lastUnit) {
                    passage.appendChild(document.createTextNode(part)); // stands alone
                    lastUnit = null;
                } else {
                    lastUnit.appendChild(document.createTextNode(part)); // glue punctuation
                }
            });
        }
    });


    // 2) One shared tooltip element
    const tip = document.createElement('div');
    tip.id = 'word-tooltip';
    document.body.appendChild(tip);

    function showWord(span) {
        const token = definitions[+span.dataset.i];
        tip.innerHTML = '';

        const head = document.createElement('div');
        head.className = 'tip-word';
        head.textContent = token.word;
        tip.appendChild(head);

        // a word can have several readings (homographs) — show them all
        token.entries.forEach(entry => {
            const py = document.createElement('div');
            py.className = 'tip-pinyin';
            py.textContent = entry.pinyin;
            tip.appendChild(py);

            const en = document.createElement('div');
            en.className = 'tip-english';
            en.textContent = entry.english.replace(/\//g, ' · '); // slash-separated → readable
            tip.appendChild(en);
        });

        if (token.new_character_flag) {
            const note = document.createElement('div');
            note.className = 'tip-note';
            note.textContent = 'This word is not on your list of known words.';
            tip.appendChild(note);
        }

        const r = span.getBoundingClientRect();
        tip.style.display = 'block';
        tip.style.top  = (window.scrollY + r.bottom + 8) + 'px';
        tip.style.left = (window.scrollX + r.left) + 'px';
    }

    async function saveWord(i) {
        const token = definitions[i];
        if (!token.entries?.length) return;   // skip punctuation / unknown chars
        const entry = token.entries[0];
        try {
            const res = await fetch('/saved-words', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                },
                body: JSON.stringify({
                    generated_text_id: SAVE_TEXT_ID,
                    word: token.word, pinyin: entry.pinyin, english: entry.english,
                }),
            });
            if (res.ok) window.dispatchEvent(new CustomEvent('word-saved', { detail: await res.json() }));
        } catch {}
    }


    const SAVE_TEXT_ID = {{ $textId ?? 'null' }};
    const CAN_SAVE     = {{ (auth()->check() && $isOwner && $textId) ? 'true' : 'false' }};


    // 3) Click a word → show; click elsewhere → hide
    passage.addEventListener('click', e => {
        const span = e.target.closest('.word');
        if (span) {
            showWord(span);
            if (CAN_SAVE) saveWord(+span.dataset.i);
        }
    });
    document.addEventListener('click', e => {
        if (!e.target.closest('.word') && !e.target.closest('#word-tooltip')) {
            tip.style.display = 'none';
        }
    });
});
</script>
@endif