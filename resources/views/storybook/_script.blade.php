{{--
    Storybook page behaviour (one Alpine component).

    Registered on alpine:init from an inline script -- the same pattern
    story.blade.php uses for savedWords -- because resources/js/app.js
    starts Alpine as soon as it loads.

    The story lives in this component's memory only. Nothing is written to
    localStorage, sessionStorage, IndexedDB, the URL or history state, and
    the story is dropped when the page is hidden for good (pagehide).
--}}
<script>
document.addEventListener('alpine:init', () => {

    // Punctuation that opens a phrase stays with the word AFTER it; all
    // other punctuation stays with the word BEFORE it.
    const OPENING = '“‘（《〈「『【〔［｛([{';
    const HAN_ONLY = /^\p{Script=Han}+$/u;

    const isOpening = (text) => text.length > 0 && Array.from(text).every((ch) => OPENING.includes(ch));

    /**
     * Turn a token list into no-wrap units for display.
     *
     *   unit  = { parts: [...] }
     *   part  = { text }                      punctuation, a space, an English name
     *         | { w: token, path, cells }     one Chinese word; cells = one {ch, py} per character
     *
     * `path` identifies this one occurrence (chapters.0.lines.2.4), so two
     * uses of the same character with different readings stay separate.
     * Token text is never changed, split or joined.
     */
    function layout(tokens, base) {
        const units = [];
        let pending = [];   // opening punctuation waiting for the next word
        let last = null;    // the unit closing punctuation attaches to

        (Array.isArray(tokens) ? tokens : []).forEach((token, index) => {
            if (!token || typeof token !== 'object') return;

            const text = token.text == null ? '' : String(token.text);
            if (text === '') return;

            if (token.kind === 'word') {
                const py = Array.isArray(token.py) ? token.py : [];
                const cells = Array.from(text).map((ch, i) => ({ ch, py: py[i] == null ? '' : String(py[i]) }));
                last = { parts: pending.concat([{ w: token, path: base + '.' + index, cells }]) };
                units.push(last);
                pending = [];
            } else if (token.kind === 'name') {
                last = { parts: pending.concat([{ text }]) };
                units.push(last);
                pending = [];
            } else if (token.kind === 'space') {
                if (pending.length) { units.push({ parts: pending }); pending = []; }
                units.push({ parts: [{ text }] });
                last = null;
            } else if (isOpening(text) || !last) {
                pending.push({ text });
            } else {
                last.parts.push({ text });
            }
        });

        if (pending.length) units.push({ parts: pending });

        return units;
    }

    /** Add the display lists the templates read. Called once, when a story arrives. */
    function prepare(story) {
        story.english_title = story.english_title == null ? '' : String(story.english_title);
        story.titleUnits = layout(story.title, 'title');

        (story.chapters || []).forEach((chapter, c) => {
            const base = 'chapters.' + c;
            const lines = Array.isArray(chapter.lines) ? chapter.lines : [];

            chapter.english_title = chapter.english_title == null ? '' : String(chapter.english_title);
            chapter.titleUnits = layout(chapter.title, base + '.title');
            chapter.lineUnits = lines.map((line, l) => layout(line, base + '.lines.' + l));
            chapter.plain = lines.map((line) => (Array.isArray(line) ? line : []).map((t) => (t && t.text) || '').join('')).join('\n');
            chapter.paragraphs = String(chapter.translation || '').split(/\n+/).map((s) => s.trim()).filter(Boolean);

            const bodyWords = lines.flat().filter((t) => t && t.kind === 'word');

            chapter.notes = (Array.isArray(chapter.focus) ? chapter.focus : []).map((note, n) => {
                const term = String((note && note.term) || '');
                const example = Array.isArray(note && note.example) ? note.example : [];

                // Pinyin and meaning come from the word as it is used in the
                // chapter; failing that from the example; failing that the
                // bare term is shown with no gloss.
                const match = bodyWords.find((t) => t.text === term)
                    || example.find((t) => t && t.kind === 'word' && t.text === term)
                    || { kind: 'word', text: term, py: [], gloss: '', red: !!(note && note.red) };

                return {
                    gloss: match.gloss || '',
                    termUnits: layout([match], base + '.focus.' + n + '.term'),
                    exampleUnits: layout(example, base + '.focus.' + n + '.example'),
                };
            });
        });

        return story;
    }

    // Print type sizes, largest first. The fit routine walks down these
    // until the sheet fits; if the last one still overflows, printing is
    // blocked rather than clipping text.
    const READ_STEPS = [
        { han: 23, gap: 18, tight: 1 }, { han: 23, gap: 12, tight: .7 }, { han: 23, gap: 8, tight: .5 },
        { han: 22, gap: 8, tight: .5 }, { han: 21, gap: 7, tight: .45 }, { han: 20, gap: 6, tight: .4 },
        { han: 19, gap: 5, tight: .35 }, { han: 18, gap: 4, tight: .3 },
    ];
    const STUDY_STEPS = [
        { han: 20, gap: 15, en: 14, tight: 1 }, { han: 20, gap: 10, en: 14, tight: .7 }, { han: 20, gap: 6, en: 14, tight: .5 },
        { han: 19, gap: 6, en: 13, tight: .5 }, { han: 18, gap: 5, en: 12.5, tight: .45 }, { han: 17, gap: 4, en: 12, tight: .4 },
        { han: 16, gap: 4, en: 11.5, tight: .35 }, { han: 16, gap: 3, en: 11, tight: .3 },
    ];

    Alpine.data('storybook', (cfg) => ({
        cfg,

        // ── create form ──
        view: 'form',
        form: { topic: '', chapters: 3, words: [], draft: '' },
        fieldErrors: { topic: '', chapters: '', words: '' },
        error: null,          // { message, detail, retry }
        busy: false,
        elapsed: 0,
        timer: null,
        requestNumber: 0,
        lastIdea: -1,

        // ── reader (memory only) ──
        story: null,
        chapter: 0,
        mode: 'read',         // read | full | study
        showTranslation: false,
        selected: null,       // the selected word token
        selectedPath: null,   // which occurrence it is
        copied: false,

        // ── print ──
        printing: false,
        printError: '',

        init() {
            // Leaving or reloading drops the story. A page restored from the
            // back/forward cache starts again with the empty form.
            window.addEventListener('pagehide', () => this.reset());
            window.addEventListener('pageshow', (event) => { if (event.persisted) this.reset(); });
            window.addEventListener('afterprint', () => { this.printing = false; });
        },

        // ───────────── derived ─────────────
        get canGenerate() { return this.cfg.wordCount > 0; },
        get current() { return this.story ? this.story.chapters[this.chapter] : null; },
        get selectedCells() {
            if (!this.selected) return [];
            const py = Array.isArray(this.selected.py) ? this.selected.py : [];
            return Array.from(String(this.selected.text || '')).map((ch, i) => ({ ch, py: py[i] == null ? '' : String(py[i]) }));
        },
        get elapsedLabel() {
            const m = Math.floor(this.elapsed / 60);
            const s = String(this.elapsed % 60).padStart(2, '0');
            return m + ':' + s + ' so far.';
        },
        get sheets() {
            if (!this.story) return [];
            const out = [];
            this.story.chapters.forEach((chapter, index) => {
                out.push({ key: index + '-read', index, chapter, full: false, number: index * 2 + 1 });
                out.push({ key: index + '-study', index, chapter, full: true, number: index * 2 + 2 });
            });
            return out;
        },

        // ───────────── create form ─────────────
        surprise() {
            const ideas = this.cfg.ideas || [];
            if (!ideas.length) return;
            let i = Math.floor(Math.random() * ideas.length);
            if (ideas.length > 1 && i === this.lastIdea) i = (i + 1) % ideas.length;
            this.lastIdea = i;
            this.form.topic = String(ideas[i]).slice(0, this.cfg.topicMax);
            this.fieldErrors.topic = '';
        },

        wordKey(event) {
            // Leave the keyboard alone while an input method is composing.
            if (event.isComposing || event.keyCode === 229) return;

            if (event.key === 'Enter' || event.key === ',' || event.key === '，' || event.key === '、') {
                event.preventDefault();
                this.addWord();
            } else if (event.key === 'Backspace' && this.form.draft === '' && this.form.words.length) {
                this.form.words.pop();
            }
        },

        addWord() {
            const parts = this.form.draft.trim().split(/[\s,，、]+/).filter(Boolean);
            if (!parts.length) { this.form.draft = ''; return true; }

            for (const word of parts) {
                if (!HAN_ONLY.test(word)) {
                    this.fieldErrors.words = 'Practice words are Chinese words, such as 车站.';
                    return false;
                }
                if (this.form.words.includes(word)) continue;
                if (this.form.words.length >= this.cfg.wordsMax) {
                    this.fieldErrors.words = 'You can add up to ' + this.cfg.wordsMax + ' practice words.';
                    return false;
                }
                this.form.words.push(word);
            }

            this.form.draft = '';
            this.fieldErrors.words = '';
            return true;
        },

        removeWord(index) {
            this.form.words.splice(index, 1);
            this.fieldErrors.words = '';
        },

        /** One request per click. Stays on this page while the server works. */
        async generate() {
            if (this.busy || !this.canGenerate) return;
            if (!this.addWord()) return;

            const mine = ++this.requestNumber;
            this.busy = true;
            this.error = null;
            this.fieldErrors = { topic: '', chapters: '', words: '' };
            this.elapsed = 0;
            this.timer = setInterval(() => { this.elapsed++; }, 1000);

            // Give up a little after the server would.
            const controller = new AbortController();
            const giveUp = setTimeout(() => controller.abort(), (this.cfg.deadlineSeconds + 45) * 1000);

            try {
                const response = await fetch(this.cfg.generateUrl, {
                    method: 'POST',
                    credentials: 'same-origin',
                    signal: controller.signal,
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-TOKEN': (document.querySelector('meta[name=csrf-token]') || {}).content || '',
                    },
                    body: JSON.stringify({
                        topic: this.form.topic.trim(),
                        chapter_count: this.form.chapters,
                        preferred_words: this.form.words,
                    }),
                });

                if (mine !== this.requestNumber) return;   // a stale reply: ignore it

                let data = null;
                if ((response.headers.get('content-type') || '').includes('application/json')) {
                    try { data = await response.json(); } catch (e) { data = null; }
                }

                if (response.ok && data && data.story && Array.isArray(data.story.chapters) && data.story.chapters.length) {
                    this.open(data.story);
                } else {
                    this.fail(response, data);
                }
            } catch (e) {
                if (mine !== this.requestNumber) return;
                this.error = {
                    message: e && e.name === 'AbortError'
                        ? 'The story took too long and the request was stopped. Nothing was saved. You can try again.'
                        : 'The connection was lost before the story arrived. Nothing was saved. You can try again.',
                    retry: true,
                };
            } finally {
                clearTimeout(giveUp);
                if (mine === this.requestNumber) {
                    this.busy = false;
                    clearInterval(this.timer);
                    this.timer = null;
                }
            }
        },

        /** Turn a failed reply into a message. The form and any open story are left as they are. */
        fail(response, data) {
            const status = response.status;
            const errors = (data && data.errors) || {};
            const pick = (key) => (Array.isArray(errors[key]) ? errors[key].join(' ') : '');

            if (status === 422) {
                this.fieldErrors.topic = pick('topic');
                this.fieldErrors.chapters = pick('chapter_count');

                const words = Object.keys(errors)
                    .filter((key) => key === 'preferred_words' || key.indexOf('preferred_words.') === 0)
                    .flatMap((key) => errors[key]);
                this.fieldErrors.words = Array.from(new Set(words)).join(' ');

                const general = [pick('profile'), pick('request')].filter(Boolean).join(' ')
                    || (data && data.error && data.error.message) || '';
                this.error = general ? { message: general, retry: false } : null;
                return;
            }

            if (status === 419 || status === 401) {
                this.error = { message: 'Your session has expired. Reload the page and sign in again to continue. Reloading clears the story in this tab, so print it first if you want to keep it.', retry: false };
                return;
            }

            if (status === 403) {
                this.error = { message: 'Storybook isn’t available for this account.', retry: false };
                return;
            }

            if (status === 429) {
                const seconds = parseInt(response.headers.get('retry-after') || '', 10);
                const wait = seconds > 0
                    ? (seconds >= 90 ? 'about ' + Math.ceil(seconds / 60) + ' minutes' : seconds + ' seconds')
                    : 'a little while';
                this.error = {
                    message: ((data && data.error && data.error.message) || 'Too many stories in a short time.') + ' Try again in ' + wait + '.',
                    retry: true,
                };
                return;
            }

            const provided = data && data.error ? data.error : null;
            this.error = {
                message: (provided && provided.message) || 'Something went wrong on the server (' + status + ') and no story came back. You can try again.',
                detail: provided ? [provided.code, provided.detail].filter(Boolean).join(' · ') : '',
                retry: true,
            };
        },

        /** A new story arrived: it replaces the old one and the reader starts fresh. */
        open(story) {
            this.story = prepare(story);
            this.chapter = 0;
            this.mode = 'read';
            this.showTranslation = false;
            this.selected = null;
            this.selectedPath = null;
            this.printError = '';
            this.printing = false;
            this.error = null;
            this.view = 'reader';
            window.scrollTo(0, 0);
        },

        newStory() {
            this.error = null;
            this.view = 'form';
            window.scrollTo(0, 0);
        },

        backToStory() {
            if (!this.story) return;
            this.view = 'reader';
            window.scrollTo(0, 0);
        },

        reset() {
            this.requestNumber++;         // any reply still on its way is ignored
            clearInterval(this.timer);
            this.timer = null;
            this.busy = false;
            this.story = null;
            this.chapter = 0;
            this.mode = 'read';
            this.showTranslation = false;
            this.selected = null;
            this.selectedPath = null;
            this.printing = false;
            this.printError = '';
            this.error = null;
            this.view = 'form';
        },

        // ───────────── reader ─────────────
        go(index) {
            if (!this.story || index < 0 || index >= this.story.chapters.length) return;
            this.chapter = index;
            this.showTranslation = false;
            this.selected = null;
            this.selectedPath = null;
            this.copied = false;
            this.$nextTick(() => {
                if (this.$root.getBoundingClientRect().top < 0) this.$root.scrollIntoView({ block: 'start' });
            });
        },

        select(part) {
            if (this.selectedPath === part.path) { this.clearSelection(); return; }
            this.selected = part.w;
            this.selectedPath = part.path;
        },

        clearSelection() {
            this.selected = null;
            this.selectedPath = null;
        },

        wordLabel(token) {
            const py = Array.isArray(token.py) ? token.py.join(' ') : '';
            return [token.text, py, token.gloss, token.red ? 'outside your HSK list' : ''].filter(Boolean).join(', ');
        },

        async copyText() {
            if (!this.current) return;
            try {
                await navigator.clipboard.writeText(this.current.plain);
                this.copied = true;
                setTimeout(() => { this.copied = false; }, 2000);
            } catch (e) {
                this.copied = false;
            }
        },

        // ───────────── print ─────────────
        /**
         * Build the sheets and shrink each one until it fits its page.
         * Returns the chapter numbers that still overflow at the smallest
         * size (empty when everything fits).
         */
        async preparePrint() {
            this.printError = '';
            this.printing = true;

            await this.$nextTick();
            await new Promise((resolve) => requestAnimationFrame(() => resolve()));
            await this.$nextTick();

            // Measure with the real fonts, not their fallbacks.
            if (document.fonts && document.fonts.ready) {
                try { await document.fonts.ready; } catch (e) { /* measure anyway */ }
            }

            const overflowing = [];

            document.querySelectorAll('.sb-print .sb-sheet').forEach((sheet) => {
                const body = sheet.querySelector('.sb-sheet-body');
                const foot = sheet.querySelector('.sb-sheet-foot');
                if (!body || !foot) return;

                const fits = () => {
                    const room = foot.getBoundingClientRect().top - 10;             // keep clear of the page number
                    const width = body.getBoundingClientRect().width + 0.5;
                    const tooTall = body.getBoundingClientRect().bottom > room;
                    const tooWide = Array.from(body.querySelectorAll('.sb-unit')).some((unit) => unit.getBoundingClientRect().width > width);
                    return !tooTall && !tooWide;
                };

                const steps = sheet.classList.contains('sb-sheet-full') ? STUDY_STEPS : READ_STEPS;
                let ok = false;

                for (const step of steps) {
                    sheet.style.setProperty('--sheet-han', step.han + 'pt');
                    sheet.style.setProperty('--sheet-gap', step.gap + 'px');
                    sheet.style.setProperty('--sheet-tight', String(step.tight));
                    if (step.en) sheet.style.setProperty('--sheet-en', step.en + 'pt');
                    if (fits()) { ok = true; break; }
                }

                if (!ok) {
                    const chapter = Number(sheet.dataset.chapter);
                    if (!overflowing.includes(chapter)) overflowing.push(chapter);
                }
            });

            return overflowing;
        },

        async print() {
            if (!this.story || this.printing) return;

            const overflowing = await this.preparePrint();

            if (overflowing.length) {
                // Never clip or drop a sentence: stop instead, and say why.
                this.printing = false;
                this.printError = 'Chapter ' + overflowing.join(' and ') + ' is too long to fit on one printed page, even at the smallest size, so printing was stopped rather than cutting text off. You can still read it here.';
                return;
            }

            // For Letter paper, 100% scale, no browser headers or footers.
            window.print();
        },
    }));
});
</script>
