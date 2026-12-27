{{--
    Reader behaviour (one Alpine component).

    Registered on alpine:init from an inline script, because
    resources/js/app.js starts Alpine as soon as it loads.

    The component holds only small view state. Looking a word up changes
    nothing about the reader's account. It saves three things for a
    signed-in reader: their pinyin choice, so every story opens with it,
    whether this story is marked as read, and the words they put on their
    known or learning list.
--}}
<script>
document.addEventListener('alpine:init', () => {

    // Print type sizes for the passage, largest first.
    const PRINT_SIZES = [20, 19, 18, 17, 16, 15, 14];

    Alpine.data('storyLibraryReader', (cfg) => ({
        count: cfg.count,
        chapter: 0,
        mode: cfg.mode,             // pinyin setting; kept when the chapter changes
        showTranslation: false,
        def: null,                  // the word in the definition panel: { text, py, gloss, known, learning }
        opener: null,               // the word to go back to, when the panel was opened with the keyboard
        marking: false,             // a word is being saved to the reader's list
        markedAt: 0,                // when the last one was saved
        announcement: '',
        read: cfg.read,             // marked as read by this reader
        readFailed: false,
        printing: false,

        init() {
            // The browser's own Print command (not just the button) gets fitted sheets too.
            window.addEventListener('beforeprint', () => this.fitSheets());

            if (cfg.remember) {
                this.$watch('mode', (mode) => savePreference('pinyin_mode', mode));
            }
        },

        // ───────────── chapters ─────────────
        go(index) {
            if (index < 0 || index >= this.count || index === this.chapter) return;

            this.chapter = index;
            this.showTranslation = false;
            this.def = null;
            this.announcement = 'Chapter ' + (index + 1) + ' of ' + this.count;

            // Back to the top of the book, not the top of the app page.
            if (this.$root.getBoundingClientRect().top < 0) this.$root.scrollIntoView({ block: 'start' });
        },

        next() {
            // On the last chapter the button reads "Restart".
            this.go(this.chapter === this.count - 1 ? 0 : this.chapter + 1);
        },

        // ───────────── read ─────────────
        // Changes at once and is then saved; goes back if saving fails.
        async setRead(read) {
            this.read = read;
            this.readFailed = false;

            let saved = false;
            try {
                const response = await fetch(cfg.readUrl, {
                    method: read ? 'POST' : 'DELETE',
                    keepalive: true,
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                    },
                });
                saved = response.ok;
            } catch (e) { /* offline */ }

            if (saved) {
                this.announcement = read ? 'Marked as read' : 'Marked as not read';
            } else {
                this.read = !read;
                this.readFailed = true;
            }
        },

        toggleTranslation() {
            this.showTranslation = !this.showTranslation;

            if (this.showTranslation) {
                this.$nextTick(() => {
                    const shown = Array.from(this.$root.querySelectorAll('.sl-trans')).find((el) => el.offsetParent !== null);
                    if (shown) shown.scrollIntoView({ block: 'nearest' });
                });
            }
        },

        // ───────────── word lookup ─────────────
        openWord(el) {
            this.def = {
                text: el.dataset.text || '', py: el.dataset.py || '', gloss: el.dataset.gloss || '',
                known: ! el.classList.contains('sl-new'),   // for a signed-in reader; red words are the others
                learning: false,                            // only true right after mark()
            };
            this.opener = null;
            this.markedAt = 0;

            // Keep the tapped word in view above the panel.
            this.$nextTick(() => {
                const panel = this.$refs.def;
                if (panel && el.getBoundingClientRect().bottom > panel.getBoundingClientRect().top - 8) {
                    el.scrollIntoView({ block: 'center' });
                }
            });
        },

        closeDef() {
            this.def = null;

            if (this.opener) this.opener.focus();
            this.opener = null;
        },

        /**
         * Put the word in the panel on the reader's known or learning list,
         * the same list as on the HSK Words page.
         *
         * The page changes only once the word is saved. A save that fails
         * changes nothing and says nothing (John, 2026-12-27).
         */
        async mark(status) {
            // The button for the other list can appear right where this one
            // was, so a double click must not press both.
            if (this.marking || Date.now() - this.markedAt < 500) return;

            const text = this.def.text;
            let saved = false;

            this.marking = true;
            try {
                const response = await fetch('/hsk-words', {
                    method: 'POST',
                    keepalive: true,
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                    },
                    body: JSON.stringify({ changes: { [text]: status } }),
                });
                saved = response.ok;
            } catch (e) { /* offline */ }
            this.marking = false;

            if (! saved) return;

            const known = status === 'known';

            // Every copy of the word, in all chapters. The print sheets
            // follow when the page is loaded again.
            this.$root.querySelectorAll('[data-sl-word]').forEach((el) => {
                if (el.dataset.text === text) el.classList.toggle('sl-new', ! known);
            });
            this.announcement = text + ' is now ' + status;

            // The reader may have closed the panel or opened another word.
            if (! this.def || this.def.text !== text) return;

            // The pressed button is about to be hidden; keep the focus here.
            const panel = this.$refs.def;
            if (panel.contains(document.activeElement)) panel.focus({ preventScroll: true });

            this.def.known = known;
            this.def.learning = ! known;
            this.markedAt = Date.now();
        },

        onClick(event) {
            const target = event.target instanceof Element ? event.target : null;
            const word = target ? target.closest('[data-sl-word]') : null;

            if (word && this.$root.contains(word)) {
                this.openWord(word);
                return;
            }

            if (target && target.closest('.sl-def')) return;   // a click inside the panel keeps it open

            this.def = null;
        },

        onKey(event) {
            if (event.key === 'Escape') {
                this.closeDef();
                return;
            }

            const target = event.target instanceof Element ? event.target : null;

            if ((event.key === 'Enter' || event.key === ' ') && target && target.matches('[data-sl-word]')) {
                event.preventDefault();
                this.openWord(target);

                // Into the panel, so its buttons are the next stop with Tab.
                if (cfg.remember) {
                    this.opener = target;
                    this.$nextTick(() => this.$refs.def.focus({ preventScroll: true }));
                }
                return;
            }

            // Arrow keys turn the chapter, unless a control that uses them has the focus.
            if (event.altKey || event.ctrlKey || event.metaKey || event.shiftKey) return;
            if (target && target.matches('input, select, textarea, [contenteditable]')) return;

            if (event.key === 'ArrowRight') this.go(this.chapter + 1);
            if (event.key === 'ArrowLeft') this.go(this.chapter - 1);
        },

        // ───────────── print ─────────────
        /**
         * Make every sheet fit its page. The passage steps down in size
         * until nothing runs off the sheet; a chapter that still does not
         * fit at the smallest size is let run on to another page, so no
         * text is ever cut off. The list of new words only takes up space
         * that is left: it never makes the text smaller or adds a page.
         */
        fitSheets() {
            const root = document.querySelector('.sl-print');
            if (!root) return;

            root.classList.add('is-measuring');

            // A reader who turned pinyin off gets a plain Reading sheet.
            if (cfg.remember) {
                root.querySelectorAll('.sl-sheet-read').forEach((sheet) => {
                    sheet.dataset.pinyin = this.mode === 'none' ? 'none' : 'new';
                });
            }

            root.querySelectorAll('.sl-sheet').forEach((sheet) => {
                sheet.classList.remove('is-long');

                const fits = () => sheet.scrollHeight <= sheet.clientHeight + 1
                    && Array.from(sheet.querySelectorAll('.sl-row')).every((row) => row.scrollWidth <= row.clientWidth + 1);

                let ok = false;
                for (const size of PRINT_SIZES) {
                    sheet.style.setProperty('--sl-fs', size + 'pt');
                    if (fits()) { ok = true; break; }
                }

                if (!ok) {
                    sheet.style.setProperty('--sl-fs', '16pt');
                    sheet.classList.add('is-long');
                }
            });

            root.classList.remove('is-measuring');
        },

        async print() {
            if (this.printing) return;
            this.printing = true;

            // Measure with the real fonts and pictures, not their stand-ins.
            try {
                if (document.fonts && document.fonts.ready) await document.fonts.ready;

                await Promise.all(Array.from(document.querySelectorAll('.sl-print img')).map((img) => {
                    if (img.hidden || img.complete || !img.decode) return null;
                    return img.decode().catch(() => {});
                }));
            } catch (e) { /* print anyway */ }

            this.fitSheets();
            this.printing = false;

            // For Letter paper. Nothing on screen changes: the reader comes back to the same chapter.
            window.print();
        },
    }));
});
</script>
