{{--
    HSK words: every word of one level at a time, as tiles. A click on a tile
    opens the word in a popup, which on a phone is a sheet from the bottom.
    The circle in its corner is the status, and a click on it moves the word
    on: unknown (gray, empty) -> learning (orange, dot) -> known (green,
    check) -> unknown.

    What each click does is set in one place: tileClick() and circleClick()
    in the script.

    $levels    [['level' => 1, 'words' => [['word', 'pinyin', 'english', 'status'], ...]], ...]
    $daysLeft  days left of the free trial; null for Premium

    Changes show immediately. queueSave() groups the next 300 ms of edits
    into one background request. A save that fails goes unnoticed for now.

    Styles are kept in the page (all under .hw), so it works without
    running `npm run build`.
--}}
<x-app-layout>
    <x-slot name="title">HSK Words</x-slot>

    <x-slot name="header">
        <h2 class="text-xl font-semibold leading-tight text-gray-800">
            HSK 词汇 · HSK Words
        </h2>
    </x-slot>

    <style>
        .hw { max-width: 80rem; margin: 0 auto; padding: 20px 8px 64px; color: #374151; }
        .hw-card { background: #fff; border-radius: 16px; padding: 20px 16px 24px; box-shadow: 0 1px 2px rgba(0, 0, 0, .05), 0 0 0 1px #f3f4f6; }
        @media (min-width: 640px) { .hw { padding: 32px 24px 72px; } .hw-card { padding: 28px 32px 36px; } }

        .hw-row { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; }
        .hw-bar { justify-content: space-between; gap: 12px 24px; margin-top: 20px; }
        .hw-note { margin-top: 16px; font-size: 13px; color: #6b7280; }

        .hw-btn { border: 1px solid #d1d5db; border-radius: 8px; background: #fff; padding: 7px 14px; font-size: 14px; font-weight: 500; color: #374151; }
        .hw-btn:hover { border-color: #9ca3af; }
        .hw-btn small { margin-left: 4px; font-size: 12px; font-weight: 400; color: #6b7280; }
        .hw-btn[aria-pressed="true"] { border-color: #4f46e5; background: #4f46e5; color: #fff; }
        .hw-btn[aria-pressed="true"] small { color: #e0e7ff; }

        .hw-key { border-width: 1px; border-style: solid; border-radius: 999px; padding: 3px 12px; font-size: 13px; font-weight: 500; }
        .hw-key b { margin-left: 4px; font-weight: 600; }

        .hw-unknown  { background: #f3f4f6; border-color: #e5e7eb; color: #4b5563; }
        .hw-learning { background: #ffedd5; border-color: #fdba74; color: #7c2d12; }
        .hw-known    { background: #dcfce7; border-color: #86efac; color: #14532d; }

        .hw-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(148px, 1fr)); gap: 8px; margin-top: 20px; }

        .hw-tile { position: relative; display: flex; border-width: 1px; border-style: solid; border-radius: 10px; }
        .hw-tile.hw-open { box-shadow: 0 0 0 2px #4f46e5; }
        .hw-main {
            flex: 1; min-width: 0; display: flex; flex-direction: column; align-items: center;
            min-height: 114px; border-radius: 9px; padding: 28px 8px 10px;
            text-align: center; touch-action: manipulation; user-select: none; -webkit-user-select: none;
        }

        {{-- The status circle. The button is much larger than the circle it shows. --}}
        .hw-circle { position: absolute; top: 0; right: 0; width: 42px; height: 42px; display: grid; place-items: center; border-radius: 9px; touch-action: manipulation; }
        .hw-ring { width: 22px; height: 22px; display: grid; place-items: center; margin: -5px -5px 0 0; border: 2px solid #6b7280; border-radius: 50%; background: #fff; }
        .hw-ring svg { display: none; width: 14px; height: 14px; }
        .hw-learning .hw-ring { border-color: #c2410c; }
        .hw-learning .hw-ring::before { content: ""; width: 10px; height: 10px; border-radius: 50%; background: #c2410c; }
        .hw-known .hw-ring { border-color: #15803d; background: #15803d; color: #fff; }
        .hw-known .hw-ring svg { display: block; }
        .hw-circle:hover .hw-ring { box-shadow: 0 0 0 4px rgba(17, 24, 39, .12); }
        .hw-tile:not(.hw-open):hover { box-shadow: 0 1px 4px rgba(0, 0, 0, .14); }
        .hw-main:focus-visible, .hw-circle:focus-visible, .hw-btn:focus-visible, .hw-popup button:focus-visible { outline: 2px solid #4f46e5; outline-offset: 2px; }

        .hw-han { font-family: "Songti SC", "Noto Serif CJK SC", "SimSun", "Noto Serif SC", serif; font-size: 25px; font-weight: 600; line-height: 1.3; }
        .hw-py  { margin-top: 2px; font-size: 13px; line-height: 18px; }
        .hw-en  { margin-top: 4px; font-size: 12.5px; line-height: 17px; overflow-wrap: anywhere; }
        .hw-grid:not(.hw-with-pinyin) .hw-py, .hw-grid:not(.hw-with-english) .hw-en { display: none; }
        {{-- Without English the tiles keep their width and get shorter, with
             the circle beside the word instead of above it. --}}
        .hw-grid:not(.hw-with-english) .hw-main { min-height: 58px; justify-content: center; padding: 10px 36px 10px 8px; }
        .hw-grid:not(.hw-with-english) .hw-circle { height: 100%; }
        .hw-grid:not(.hw-with-english) .hw-ring { margin-top: 0; }

        .hw-sr { position: absolute; width: 1px; height: 1px; overflow: hidden; clip: rect(0 0 0 0); white-space: nowrap; }
        {{-- The word popup. A native <dialog>: the browser keeps the keyboard
             inside it, closes it on Esc and blocks the page behind it. It
             hangs from a fixed height, so its top stays put from word to word. --}}
        html { scrollbar-gutter: stable; }
        html:has(.hw-popup[open]) { overflow: hidden; }
        .hw-popup {
            width: calc(100% - 32px); max-width: 520px; max-height: 84vh; margin: 8vh auto auto; border: 0; border-radius: 18px; padding: 0;
            overflow-y: auto; overscroll-behavior: contain; background: #fff; color: #374151; font-size: 15px;
            box-shadow: 0 20px 50px rgba(0, 0, 0, .28);
        }
        .hw-popup::backdrop { background: rgba(17, 24, 39, .45); }
        .hw-popup:focus { outline: none; }
        .hw-inside { padding: 16px 24px 26px; }
        @media (max-width: 639px) {
            .hw-popup { width: 100%; max-width: none; margin: auto 0 0; border-radius: 18px 18px 0 0; }
            .hw-inside { padding: 14px 18px max(24px, env(safe-area-inset-bottom)); }
        }
        .hw-top { display: flex; align-items: center; gap: 4px; }
        .hw-top > :first-child { margin-right: auto; }
        .hw-icon { width: 36px; height: 36px; display: grid; place-items: center; border-radius: 8px; color: #4b5563; }
        .hw-icon:hover { background: #f3f4f6; }
        .hw-icon svg { width: 18px; height: 18px; }
        .hw-big { font-family: "Songti SC", "Noto Serif CJK SC", "SimSun", "Noto Serif SC", serif; font-size: 42px; font-weight: 600; line-height: 1.25; color: #111827; }
        .hw-status { display: flex; gap: 6px; margin-top: 14px; }
        .hw-status button { flex: 1; border: 1px solid #d1d5db; border-radius: 8px; padding: 7px 0; font-size: 13px; font-weight: 500; }
        .hw-status button[aria-pressed="true"].hw-unknown { border-color: #9ca3af; }
        .hw-label { margin-top: 20px; font-size: 12px; font-weight: 600; color: #6b7280; }
        .hw-sentence { margin-top: 6px; font-family: "Songti SC", "Noto Serif CJK SC", "SimSun", "Noto Serif SC", serif; font-size: 20px; line-height: 1.5; color: #111827; }
        .hw-sentence b { color: #c0392b; }
        .hw-soft { color: #6b7280; }
        .hw-link { margin-top: 6px; font-size: 13px; font-weight: 500; color: #4f46e5; }
        .hw-link:hover { text-decoration: underline; }
        .hw-char { display: flex; gap: 14px; margin-top: 10px; border-top: 1px solid #f3f4f6; padding-top: 10px; }
        .hw-char > span { font-family: "Songti SC", "Noto Serif CJK SC", "SimSun", "Noto Serif SC", serif; font-size: 30px; font-weight: 600; line-height: 1.2; color: #111827; }
        .hw-chips { display: flex; flex-wrap: wrap; gap: 6px; margin-top: 6px; }
        .hw-chip { border-width: 1px; border-style: solid; border-radius: 7px; padding: 3px 9px; font-size: 14px; }
        .hw-chip:hover { border-color: #6b7280; }

        .hw-trial { justify-content: space-between; margin-bottom: 20px; border-radius: 8px; padding: 10px 14px; background: #eef5f1; font-size: 14px; color: #16423c; }
        .hw-trial a { font-weight: 500; text-decoration: underline; text-underline-offset: 3px; }

        .hw-credit { margin-top: 16px; padding: 0 8px; font-size: 12px; color: #6b7280; }
        .hw-credit a { text-decoration: underline; }
    </style>

    <div class="hw" x-data="hskWords({ levels: @js($levels) })"
         @pagehide.window="flushChanges()">
        <div class="hw-card">

            @if ($daysLeft !== null)
                <div class="hw-row hw-trial">
                    <span>Word tracking is free for {{ $daysLeft }} more {{ Str::plural('day', $daysLeft) }}.</span>
                    <a href="{{ route('premium') }}">See Premium</a>
                </div>
            @endif

            <div class="hw-row" role="group" aria-label="HSK level">
                <template x-for="l in levels" :key="l.level">
                    <button type="button" class="hw-btn" :aria-pressed="l.level === level" @click="show(l.level)">
                        <span x-text="'HSK ' + l.level"></span>
                        <small x-text="l.words.length + ' words'"></small>
                    </button>
                </template>
            </div>

            <div class="hw-row hw-bar">
                <div class="hw-row">
                    <span class="hw-key hw-unknown">Unknown <b x-text="count('unknown')"></b></span>
                    <span class="hw-key hw-learning">Learning <b x-text="count('learning')"></b></span>
                    <span class="hw-key hw-known">Known <b x-text="count('known')"></b></span>
                </div>
                <div class="hw-row">
                    <button type="button" class="hw-btn" @click="toggle('english')" x-text="english ? 'Hide English' : 'Show English'">Hide English</button>
                    <button type="button" class="hw-btn" @click="toggle('pinyin')" x-text="pinyin ? 'Hide pinyin' : 'Show pinyin'">Show pinyin</button>
                    <button type="button" class="hw-btn" x-show="undo || count('known') < words.length" @click="toggleAll()"
                            x-text="undo ? 'Undo' : 'Mark all HSK ' + level + ' as known'">Mark all as known</button>
                </div>
            </div>

            <p class="hw-note">
                Click a word to open it. Click its circle to change it: unknown, learning, known.
            </p>

            <div class="hw-grid" :class="{ 'hw-with-english': english, 'hw-with-pinyin': pinyin }">
                <template x-for="w in words" :key="w.word">
                    <div class="hw-tile" :class="['hw-' + w.status, opened && opened.word === w.word ? 'hw-open' : '']" :data-word="w.word">
                        <button type="button" class="hw-main" @click="tileClick(w)">
                            <span class="hw-han" lang="zh-Hans" x-text="w.word"></span>
                            <span class="hw-py" x-text="w.pinyin"></span>
                            <span class="hw-en" x-text="w.english"></span>
                        </button>
                        <button type="button" class="hw-circle" @click="circleClick(w)"
                                :title="label(w.status) + ' → ' + nextOf(w.status)"
                                :aria-label="w.word + ': ' + w.status + '. Change to ' + nextOf(w.status)">
                            <span class="hw-ring"><svg fill="none" viewBox="0 0 24 24" stroke-width="4" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" /></svg></span>
                        </button>
                    </div>
                </template>
            </div>
        </div>

        {{-- A click on the dialog itself, not its contents, is a click outside.
             It must also start there, so selecting text never closes it. --}}
        <dialog class="hw-popup" tabindex="-1" :aria-label="opened ? 'About ' + opened.word : ''" x-data="{ outside: false }" @mousedown="outside = $event.target === $el" @click.self="outside && close()" @close="closed()">
            <template x-if="opened">
                <div class="hw-inside">
                    <div class="hw-top">
                        <span>
                            <button type="button" class="hw-link" style="margin: 0" x-show="trail.length" @click="back()">
                                ← <span lang="zh-Hans" x-text="trail.length ? trail[trail.length - 1].word : ''"></span>
                            </button>
                            <span class="hw-soft" x-show="! trail.length" x-text="'HSK ' + levelOf(opened)"></span>
                        </span>
                        <button type="button" class="hw-icon" aria-label="Close" @click="close()">
                            <svg fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" /></svg>
                        </button>
                    </div>

                    <p class="hw-big" lang="zh-Hans" x-text="opened.word"></p>
                    <p x-text="opened.pinyin"></p>
                    <p x-text="opened.english"></p>

                    <div class="hw-status" role="group" aria-label="Status">
                        <template x-for="s in ['unknown', 'learning', 'known']" :key="s">
                            <button type="button" :class="opened.status === s ? 'hw-' + s : ''" :aria-pressed="opened.status === s"
                                    @click="setStatus(opened, s)" x-text="label(s)"></button>
                        </template>
                    </div>

                    <p class="hw-label hw-soft" x-show="! details && ! failed">Loading…</p>
                    <p class="hw-label" x-show="failed">
                        This word’s details couldn’t be loaded.
                        <button type="button" class="hw-link" @click="load(opened)">Try again</button>
                    </p>

                    <template x-if="details">
                        <div>
                            <p class="hw-label" x-text="details.examples.length > 1 ? 'Examples' : 'Example'"></p>
                            <template x-for="e in details.examples" :key="e.chinese">
                                <div>
                                    <p class="hw-sentence" lang="zh-Hans"><template x-for="(part, i) in split(e.chinese, opened.word)" :key="i"><span><b x-show="i % 2" x-text="i % 2 ? part : ''"></b><span x-text="i % 2 ? '' : part"></span></span></template></p>
                                    <p class="hw-soft" x-show="translation" x-text="e.pinyin"></p>
                                    <p x-show="translation" x-text="e.english"></p>
                                </div>
                            </template>
                            <button type="button" class="hw-link" @click="toggle('translation')" x-text="translation ? 'Hide translation' : 'Show translation'"></button>

                            <p class="hw-label" x-text="opened.word.length > 1 ? 'Characters' : 'Words with ' + opened.word"></p>
                            <template x-for="(c, i) in details.characters" :key="i">
                                <div :class="opened.word.length > 1 ? 'hw-char' : ''">
                                    <span lang="zh-Hans" x-show="opened.word.length > 1" x-text="c.character"></span>
                                    <div>
                                        <p x-show="c.meaning" x-text="c.pinyin + ' · ' + c.meaning"></p>
                                        <div class="hw-chips" x-data="{ all: false }">
                                            <template x-for="w in related(c.character).slice(0, all ? undefined : 12)" :key="w.word">
                                                <button type="button" class="hw-chip" :class="'hw-' + w.status" lang="zh-Hans" @click="follow(w)">
                                                    <span x-text="w.word"></span><span class="hw-sr" lang="en" x-text="w.status"></span>
                                                </button>
                                            </template>
                                            <button type="button" class="hw-link" style="margin: 0" x-show="! all && related(c.character).length > 12" @click="all = true"
                                                    x-text="'+' + (related(c.character).length - 12) + ' more'"></button>
                                        </div>
                                        <p class="hw-soft" x-show="! related(c.character).length">No other words in this list use it.</p>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </template>
                </div>
            </template>
        </dialog>

        <p class="hw-credit">
            HSK 3.0 word data: hsk3-vocabulary by Yujay
            (<a href="https://hanzidrill.com/open-data" target="_blank" rel="noopener">hanzidrill.com/open-data</a>),
            <a href="https://creativecommons.org/licenses/by/4.0/" target="_blank" rel="noopener">CC BY 4.0</a>, adapted.
        </p>
    </div>

    <script>
        document.addEventListener('alpine:init', () => {
            const NEXT = { unknown: 'learning', learning: 'known', known: 'unknown' };

            // Show / hide choices, kept in this browser. Storage can be
            // blocked (private windows), so the page never depends on it.
            const remembered = (key, fallback) => {
                try {
                    const value = localStorage.getItem('hsk-words.' + key);
                    return value === null ? fallback : value === '1';
                } catch { return fallback; }
            };

            Alpine.data('hskWords', ({ levels }) => {

            // Where each word is, and which words use each character, as
            // [level index, word index]. Built once.
            const place = {}, using = {};
            levels.forEach((l, i) => l.words.forEach((w, j) => {
                place[w.word] = [i, j];
                new Set(w.word).forEach(c => (using[c] ??= []).push([i, j]));
            }));

            const loaded = {};   // word => details, so a word loads once

            // One batch per page, shared by the tiles, popup, Mark all and
            // Undo. These bookkeeping values never need to trigger a redraw.
            let pendingChanges = {};
            let saveTimer = null;
            let root;            // the page's element, set in init()

            return {
                levels,
                level: levels[0].level,
                english: remembered('english', true),
                pinyin: remembered('pinyin', false),
                undo: null,   // the level's statuses before "Mark all"

                opened: null,        // the word in the popup
                details: null,       // its examples and characters, once loaded
                failed: false,
                trail: [],           // words to go back to
                translation: remembered('translation', true),

                init() {
                    root = this.$root;
                },

                // What a click on a tile and on its circle does.
                tileClick(word)   { this.trail = []; this.open(word); },
                circleClick(word) { this.setStatus(word, NEXT[word.status]); },

                get words() {
                    return this.levels.find(l => l.level === this.level).words;
                },

                count(status) {
                    return this.words.filter(w => w.status === status).length;
                },

                show(level) {
                    this.level = level;
                    this.undo = null;
                },

                toggle(key) {
                    this[key] = ! this[key];
                    try { localStorage.setItem('hsk-words.' + key, this[key] ? '1' : '0'); } catch {}
                },

                nextOf(status) {
                    return NEXT[status];
                },

                label(status) {
                    return status[0].toUpperCase() + status.slice(1);
                },

                setStatus(word, status) {
                    this.undo = null;
                    if (word.status === status) return;
                    word.status = status;
                    this.queueSave({ [word.word]: status });
                },

                queueSave(changes) {
                    // The latest selection wins for each word in this batch.
                    Object.assign(pendingChanges, changes);

                    // Only the first click starts the clock. Further clicks
                    // never postpone the save, even during continuous editing.
                    if (saveTimer === null) {
                        saveTimer = setTimeout(() => this.flushChanges(), 300);
                    }
                },

                flushChanges() {
                    // Leaving the page can end the window early. Cancel the
                    // timer so the same batch cannot be sent a second time.
                    if (saveTimer === null) return;
                    clearTimeout(saveTimer);
                    saveTimer = null;

                    // Hand off this batch. The next click opens a new window.
                    const changes = pendingChanges;
                    pendingChanges = {};
                    if (!Object.keys(changes).length) return;

                    fetch('/hsk-words', {
                        method: 'POST',
                        keepalive: true, // Allow a batch to finish during navigation.
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                        },
                        body: JSON.stringify({ changes }),
                    }).catch(() => {});
                },

                // ── The word popup ─────────────────────────────────

                open(word) {
                    const popup = root.querySelector('.hw-popup');
                    this.opened = word;
                    this.load(word);
                    this.$nextTick(() => {
                        if (! popup.open) { popup.showModal(); popup.focus({ preventScroll: true }); }
                        popup.scrollTop = 0;
                        // The button that was pressed may be gone.
                        if (! popup.contains(document.activeElement)) popup.focus({ preventScroll: true });
                        this.tile(word)?.scrollIntoView({ block: 'nearest' });
                    });
                },

                close() {
                    root.querySelector('.hw-popup').close();
                },

                // Runs however the popup was closed, Esc included.
                closed() {
                    const tile = this.tile(this.opened);
                    this.opened = null;
                    this.trail = [];
                    tile?.querySelector('.hw-main').focus({ preventScroll: true });
                },

                follow(word) {
                    this.trail.push(this.opened);
                    this.open(word);
                },

                back() {
                    this.open(this.trail.pop());
                },

                async load(word) {
                    this.failed = false;
                    this.details = loaded[word.word] ?? null;
                    if (this.details) return;
                    try {
                        const res = await fetch('/hsk-words/' + encodeURIComponent(word.word), { headers: { Accept: 'application/json' } });
                        if (! res.ok) throw new Error();
                        loaded[word.word] = await res.json();
                        if (this.opened?.word === word.word) this.details = loaded[word.word];
                    } catch {
                        if (this.opened?.word === word.word) this.failed = true;
                    }
                },

                tile(word) {
                    return root.querySelector('[data-word="' + word.word + '"]');
                },

                levelOf(word) {
                    return this.levels[place[word.word][0]].level;
                },

                // Other words with this character, lowest level first.
                related(character) {
                    return (using[character] ?? [])
                        .map(([i, j]) => this.levels[i].words[j])
                        .filter(w => w.word !== this.opened?.word);
                },

                // Odd parts are the word itself.
                split(sentence, word) {
                    return sentence.split(word).flatMap((part, i) => i ? [word, part] : [part]);
                },

                // "Mark all" and its undo, saved together in one go.
                toggleAll() {
                    const before = this.words.map(w => w.status);
                    const after  = this.undo ?? before.map(() => 'known');
                    const changes = {};

                    this.words.forEach((w, i) => {
                        if (w.status === after[i]) return;
                        w.status = after[i];
                        changes[w.word] = after[i];
                    });

                    this.undo = this.undo ? null : before;
                    this.queueSave(changes);
                },
            };
            });
        });
    </script>
</x-app-layout>
