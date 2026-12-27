{{--
    Storybook Library styles ("Chinese Reader Classic").

    Kept in the page, not in app.css / Tailwind:
      - the look is this feature's own (white page, red 读 seal, serif
        titles, fine rules) and is used nowhere else;
      - the page works without running `npm run build`;
      - the print rules (@page, hide-everything-else) can only ever apply
        to these pages.

    Every selector starts at .sl (the wrapper these pages put around
    their content) and every class is prefixed sl-, so nothing leaks into
    or out of the app. The pages sit inside the app's own layout: its nav
    bar and page header are untouched.

    Pinyin is always in the HTML (<ruby>字<rt>zì</rt></ruby>) and hidden
    by default. A data-pinyin attribute decides what shows: "all" = every
    word; "new" = only words the reader does not know (.sl-new); no
    attribute or "none" = hidden. New words are red in both "all" and "new". On screen it sits on the .sl
    wrapper itself; on a print sheet it sits on the sheet.
--}}
<style>
    .sl, .sl *, .sl *::before, .sl *::after { box-sizing: border-box; }
    .sl [hidden], .sl [x-cloak] { display: none !important; }

    .sl {
        color: #192d2a; font-size: 15px; line-height: normal;
        --sl-red: #b6201b; --sl-line: #deddd5; --sl-ink: #142e29; --sl-muted: #576762;
        --sl-han: "Songti SC", "Noto Serif CJK SC", "SimSun", "Noto Serif SC", serif;
    }

    .sl a { color: inherit; text-decoration: none; }
    .sl button, .sl select {
        cursor: pointer; font: inherit; color: inherit; background: #fff;
        border: 1px solid var(--sl-line); border-radius: 6px; padding: 9px 14px;
    }
    .sl select { -webkit-appearance: menulist; appearance: auto; background-image: none; line-height: normal; }
    .sl select:focus, .sl input:focus { box-shadow: none; border-color: #8a978f; }
    .sl button:hover, .sl select:hover { border-color: #8a978f; }
    .sl button:disabled { opacity: .35; cursor: default; }
    .sl .sl-word:focus-visible, .sl button:focus-visible, .sl a:focus-visible,
    .sl select:focus-visible, .sl input:focus-visible { outline: 2px solid #29665c; outline-offset: 3px; }
    .sl .sl-sr { position: absolute; width: 1px; height: 1px; margin: -1px; overflow: hidden; clip: rect(0 0 0 0); white-space: nowrap; }

    /* ───────────── frame, header, title row ───────────── */
    /* Same width as the app's nav bar (max-w-7xl) and the side padding its
       content pages use (px-2 / sm:px-6 / lg:px-8). */
    .sl.sl-page { max-width: 80rem; margin: 0 auto; padding: 20px 8px 64px; }
    @media (min-width: 640px) { .sl.sl-page { padding: 32px 24px 72px; } }
    @media (min-width: 1024px) { .sl.sl-page { padding: 40px 32px 80px; } }

    /* The app's white card (rounded-2xl bg-white shadow-sm ring-1 ring-gray-100). */
    .sl .sl-frame { background: #fff; border-radius: 16px; box-shadow: 0 1px 2px rgba(0, 0, 0, .05), 0 0 0 1px #f3f4f6; padding: 6px 48px 48px; }
    .sl .sl-navhead, .sl .sl-chapters, .sl .sl-controls, .sl .sl-end, .sl .sl-turn, .sl .sl-crumbs {
        display: flex; align-items: center; justify-content: space-between; gap: 9px;
    }
    .sl .sl-crumbs { padding: 0 8px 16px; font-size: 14px; }
    .sl .sl-crumbs a { color: #6b7280; }
    .sl .sl-crumbs a:hover { color: var(--sl-red); }
    .sl .sl-crumbs button { font-size: 13px; }
    /* Under the card, at its right edge. The padding makes it easier to tap. */
    .sl .sl-crumbs-end { justify-content: flex-end; padding: 6px 0 0; }
    .sl .sl-crumbs-end a { padding: 12px 8px; }
    .sl .sl-filters, .sl .sl-meta { display: flex; align-items: center; gap: 16px; }
    .sl .sl-meta { font-size: 13px; color: var(--sl-muted); }

    .sl .sl-navhead { padding: 28px 0 25px; }
    .sl .sl-h1 { font: normal 42px Georgia, serif; letter-spacing: -1px; margin: 0; overflow-wrap: anywhere; }
    .sl .sl-h1-zh, .sl .sl-h1-zh.sl-cn { display: inline-block; font-size: 21px; letter-spacing: 0; padding-left: 12px; color: var(--sl-muted); }
    .sl .sl-k { font-size: 11px; letter-spacing: 1.8px; text-transform: uppercase; font-weight: 650; color: #69746d; }

    .sl .sl-chapters { flex-shrink: 0; }
    .sl .sl-chapters .sl-k { padding-right: 6px; }
    .sl .sl-chapters button { border-radius: 50%; width: 34px; height: 34px; padding: 0; font-size: 14px; }
    .sl .sl-chapters button[aria-current="step"], .sl .sl-primary { background: var(--sl-ink); color: #fff; border-color: var(--sl-ink); }

    /* ───────────── pictures ───────────── */
    .sl .sl-art { width: 100%; display: block; aspect-ratio: 2.30; object-fit: cover; border-radius: 6px; }
    .sl .sl-art-missing {
        display: flex; align-items: center; justify-content: center; padding: 16px; text-align: center;
        background: #f6f5f0; border: 1px solid var(--sl-line); color: #8a938d; font: italic 17px/1.35 Georgia, serif;
    }

    /* ───────────── Chinese text ───────────── */
    .sl .sl-cn { font-family: var(--sl-han); color: #151a19; }
    .sl .sl-unit { display: inline-block; white-space: nowrap; vertical-align: baseline; }
    .sl .sl-word { display: inline-block; border-radius: 4px; line-height: 1.25; white-space: nowrap; letter-spacing: 0; vertical-align: baseline; }
    .sl .sl-word[data-sl-word] { cursor: pointer; }
    .sl .sl-word[data-sl-word]:hover, .sl .sl-word[data-sl-word]:focus-visible { background: #f6e8cb; }
    .sl .sl-pun { vertical-align: baseline; line-height: 1.2; }
    .sl ruby { ruby-align: center; }
    .sl rt { display: none; font: normal .43em/1.25 system-ui, -apple-system, "Segoe UI", Roboto, sans-serif; color: #596a66; letter-spacing: 0; white-space: nowrap; padding: 0 .07em; }
    /* "revert" = as the browser normally shows <rt>. Not "ruby-text": Safari does not know it and keeps the pinyin hidden. */
    .sl[data-pinyin="all"] rt, .sl [data-pinyin="all"] rt, .sl[data-pinyin="new"] .sl-new rt { display: revert; }
    .sl[data-pinyin="all"] .sl-new, .sl[data-pinyin="new"] .sl-new,
    .sl[data-pinyin="all"] .sl-new rt, .sl[data-pinyin="new"] .sl-new rt { color: var(--sl-red); }

    /* ───────────── reader ───────────── */
    .sl .sl-spread { display: grid; grid-template-columns: 46% 1fr; gap: 5%; }
    .sl .sl-voc { margin: 23px 0; }
    .sl .sl-vrow { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; align-items: center; padding: 12px 0; border-bottom: 1px solid var(--sl-line); }
    .sl .sl-vrow small { font-size: 13px; margin-left: 10px; }
    .sl .sl-vrow .sl-cn { font-size: 23px; }
    .sl .sl-vrow .sl-sample { font-size: 18px; }
    .sl .sl-hint { color: #6a756e; font-size: 13px; line-height: 1.6; margin: 0; }

    .sl .sl-controls { border-bottom: 1px solid var(--sl-line); padding-bottom: 13px; }
    .sl .sl-h2 { font-size: 29px; font-weight: 500; margin: 0; overflow-wrap: anywhere; }

    /* Pinyin for a signed-in reader: Off, New or All. The thumb follows the
       page's own data-pinyin, so it is right before Alpine starts. */
    .sl .sl-pick { display: flex; flex-shrink: 0; align-items: center; gap: 12px; font-size: 11px; font-weight: 600; letter-spacing: .18em; text-transform: uppercase; color: #6b7280; }
    .sl .sl-pick-track { position: relative; display: grid; grid-template-columns: repeat(3, 46px); height: 30px; padding: 3px; border-radius: 15px; background: #e9eaec; }
    .sl .sl-pick-track::before { content: ""; position: absolute; top: 3px; left: 3px; width: 46px; height: 24px; border-radius: 12px; background: #4f46e5; transition: transform .2s, background-color .2s; }
    .sl[data-pinyin="none"] .sl-pick-track::before { background: #6b7280; }
    .sl[data-pinyin="new"] .sl-pick-track::before { transform: translateX(46px); }
    .sl[data-pinyin="all"] .sl-pick-track::before { transform: translateX(92px); }
    .sl .sl-pick-track label { position: relative; display: block; cursor: pointer; }
    .sl .sl-pick-track input { position: absolute; width: 1px; height: 1px; opacity: 0; }
    .sl .sl-pick-track span { display: grid; place-items: center; height: 24px; border-radius: 12px; font-size: 12.5px; letter-spacing: 0; text-transform: none; color: #4b5563; transition: color .2s; }
    .sl .sl-pick-track input:checked + span { color: #fff; }
    .sl .sl-pick-track input:focus-visible + span { outline: 2px solid #29665c; outline-offset: 3px; }

    /* Pinyin for a visitor: on or off, as on the generated texts. */
    .sl .sl-switch { display: inline-flex; flex-shrink: 0; align-items: center; gap: 12px; cursor: pointer; font-size: 11px; font-weight: 600; letter-spacing: .18em; text-transform: uppercase; color: #6b7280; }
    .sl .sl-switch input { position: absolute; width: 1px; height: 1px; opacity: 0; }
    .sl .sl-switch span { position: relative; width: 44px; height: 24px; border-radius: 12px; background: #d1d5db; transition: background-color .2s; }
    .sl .sl-switch span::before { content: ""; position: absolute; top: 2px; left: 2px; width: 20px; height: 20px; border-radius: 50%; background: #fff; box-shadow: 0 1px 3px rgba(0, 0, 0, .2); transition: transform .2s; }
    .sl .sl-switch input:checked + span { background: #4f46e5; }
    .sl .sl-switch input:checked + span::before { transform: translateX(20px); }
    .sl .sl-switch input:focus-visible + span { outline: 2px solid #29665c; outline-offset: 3px; }

    .sl .sl-story { font-size: clamp(20px, 2.15vw, 26px); display: flex; flex-direction: column; gap: 6px; padding: 16px 0 22px; }
    /* Every line has the same height, with room for pinyin, so nothing moves
       up or down when pinyin is switched on and wrapped lines never crowd. */
    .sl .sl-row { display: block; line-height: 2.15; }
    .sl .sl-row ruby { line-height: 1.15; }
    .sl .sl-row rt { margin: 0 .05em; }
    .sl .sl-row .sl-pun { display: inline-block; }

    /* Pinyin in the top right corner of the card. Below 841px the picture is
       between the title and the text, so there it stays above the text. */
    @media screen and (min-width: 841px) {
        .sl .sl-frame { position: relative; }
        .sl .sl-booktop { padding-right: 260px; }
        .sl .sl-pick, .sl .sl-switch { position: absolute; top: 43px; right: 48px; }
        .sl .sl-switch { top: 46px; }
    }

    .sl .sl-end { flex-wrap: wrap; padding-top: 18px; border-top: 1px solid var(--sl-line); font-size: 14px; }
    .sl .sl-end button { white-space: nowrap; }
    .sl .sl-turn { flex-wrap: wrap; justify-content: flex-end; margin-left: auto; }   /* stays right when it wraps */
    .sl .sl-readbox b, .sl .sl-meta b { font-weight: 600; color: #29665c; }
    .sl .sl-end .sl-undo { padding: 6px; border: 0; background: none; color: var(--sl-muted); text-decoration: underline; text-underline-offset: 3px; }
    .sl .sl-failed { margin: 10px 0 0; text-align: right; font-size: 14px; color: var(--sl-red); }
    .sl .sl-trans { font: 18px/1.55 Georgia, serif; padding: 18px 0 55px; white-space: pre-line; }

    .sl .sl-def {
        position: fixed; bottom: 20px; left: 50%; transform: translateX(-50%); z-index: 2;
        width: min(430px, 95%); padding: 15px 20px; overflow-wrap: anywhere;
        background: #fff; color: #192d2a; border: 1px solid #bcbdb4; border-radius: 10px; box-shadow: 0 8px 35px #15221826;
    }
    .sl .sl-def b { font: 25px var(--sl-han); }
    .sl .sl-def button { float: right; padding: 2px 8px; }
    .sl .sl-def .sl-pron { margin-left: 12px; font-size: 16px; }
    .sl .sl-def div { margin-top: 6px; }
    .sl .sl-def .sl-def-text { margin-top: 0; }
    .sl .sl-def:focus { outline: none; }

    /* The reader's own list, under the meaning. Quieter than the word and its
       meaning, with the colors and circles of the HSK Words page. */
    .sl .sl-def[data-known] { background: #dcfce7; border-color: #86efac; }
    .sl .sl-def .sl-mark { display: flex; align-items: center; justify-content: flex-end; gap: 6px; min-height: 28px; margin-top: 10px; font-size: 12.5px; }
    .sl .sl-mark span { display: inline-flex; align-items: center; gap: 6px; margin-right: 8px; font-weight: 500; }
    .sl .sl-mark i { display: grid; place-items: center; width: 15px; height: 15px; border: 1.5px solid; border-radius: 50%; background: #fff; }
    .sl .sl-mark-known { color: #166534; }
    .sl .sl-mark-known i { border-color: #15803d; background: #15803d; color: #fff; }
    .sl .sl-mark-known svg { width: 9px; height: 9px; }
    .sl .sl-mark-learning { color: #9a3412; }
    .sl .sl-mark-learning i { border-color: #c2410c; }
    .sl .sl-mark-learning i::before { content: ""; width: 7px; height: 7px; border-radius: 50%; background: #c2410c; }
    .sl .sl-def .sl-mark button {
        float: none; position: relative; display: inline-flex; align-items: center; gap: 5px; height: 28px; padding: 0 10px 0 7px;
        color: var(--sl-muted); white-space: nowrap; touch-action: manipulation; -webkit-user-select: none; user-select: none;
    }
    .sl .sl-mark button::after { content: ""; position: absolute; inset: -8px -3px; }   /* easier to tap than it looks */
    .sl .sl-mark button svg { width: 16px; height: 16px; }
    .sl .sl-mark[aria-busy="true"] button { opacity: .5; transition: opacity .2s .3s; }   /* only when a save is slow */

    /* ───────────── shelf ───────────── */
    .sl .sl-shelves { display: grid; gap: 12px; min-width: 0; }
    .sl .sl-shelves .sl-k { margin-right: 4px; }
    .sl .sl-levels { display: flex; flex-wrap: wrap; align-items: center; gap: 7px; font-size: 14px; }
    .sl .sl-levels a, .sl .sl-levels button { font-size: inherit; line-height: normal; white-space: nowrap; padding: 8px 12px; border: 1px solid var(--sl-line); border-radius: 6px; }
    .sl .sl-levels nav { display: contents; }
    .sl .sl-levels a:hover { border-color: #8a978f; }
    .sl .sl-levels .sl-readtoggle { margin-left: 12px; }
    .sl .sl-levels .sl-readtoggle[data-on] { color: #29665c; background: #eef5f1; border-color: #29665c; }
    .sl .sl-levels a[aria-current="page"] { background: var(--sl-ink); color: #fff; border-color: var(--sl-ink); }
    .sl .sl-levels button { position: relative; cursor: default; color: #a3aaa6; background: #f6f6f3; }
    .sl .sl-levels button:hover { border-color: var(--sl-line); }
    .sl .sl-levels button::after {
        content: attr(data-soon); position: absolute; left: 50%; transform: translateX(-50%); bottom: calc(100% + 7px); z-index: 5;
        padding: 6px 10px; border-radius: 6px; background: var(--sl-ink); color: #fff; font-size: 12px;
        opacity: 0; visibility: hidden; pointer-events: none;
    }
    .sl .sl-levels button:hover::after, .sl .sl-levels button:focus::after { opacity: 1; visibility: visible; }
    .sl .sl-filters { gap: 9px; margin: 0; min-width: 0; }
    .sl .sl-filters input { font: inherit; color: inherit; background: #fff; border-radius: 6px; border: 1px solid var(--sl-line); padding: 10px 13px; width: 255px; min-width: 0; }
    .sl .sl-grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 36px 24px; }
    .sl .sl-card { display: block; border-bottom: 1px solid var(--sl-line); padding-bottom: 21px; }
    .sl .sl-card.is-read .sl-art { opacity: .5; }
    .sl .sl-card.is-read h2, .sl .sl-card.is-read .sl-cn { color: #7b8782; }
    .sl .sl-card:hover .sl-art { filter: brightness(.95); }
    .sl .sl-card:hover h2 { color: var(--sl-red); }
    .sl .sl-meta { justify-content: space-between; margin: 15px 0 10px; font-size: 12px; }
    .sl .sl-card h2 { font: normal 28px Georgia, serif; letter-spacing: -.6px; margin: 0 0 4px; overflow-wrap: anywhere; }
    .sl .sl-card .sl-cn { display: block; font-size: 21px; margin: 7px 0 0; }
    .sl .sl-card p { font-size: 14px; line-height: 1.6; color: var(--sl-muted); margin: 10px 0 0; }
    .sl .sl-note { color: var(--sl-muted); font-size: 15px; line-height: 1.6; margin: 8px 0 0; }
    .sl .sl-note a { text-decoration: underline; text-underline-offset: 4px; }
    .sl .sl-note-alone { padding-top: 40px; }
    .sl .sl-pager { display: flex; align-items: center; justify-content: center; gap: 16px; padding-top: 34px; font-size: 13px; color: var(--sl-muted); }
    .sl .sl-pager a { border: 1px solid var(--sl-line); border-radius: 6px; padding: 8px 13px; color: #192d2a; }
    .sl .sl-pager a:hover { border-color: #8a978f; }

    .sl.sl-print { display: none; }

    /* ───────────── smaller screens ───────────── */
    @media screen and (max-width: 1100px) {
        .sl .sl-chapters { gap: 6px; }
        .sl .sl-chapters .sl-k { display: none; }
    }

    @media screen and (max-width: 980px) {
        .sl .sl-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .sl .sl-navhead { flex-wrap: wrap; row-gap: 14px; }
        .sl .sl-filters { width: 100%; flex-wrap: wrap; }
        .sl .sl-filters input { flex: 1 1 200px; min-width: 0; }
    }

    @media screen and (max-width: 840px) {
        .sl .sl-spread { display: flex; flex-direction: column; }
        .sl .sl-frame, .sl .sl-crumbs { max-width: 612px; margin-left: auto; margin-right: auto; }
        .sl .sl-frame { padding: 2px 16px 28px; }
        .sl .sl-h1 { font-size: 28px; }
        .sl .sl-h1-zh, .sl .sl-h1-zh.sl-cn { display: none; }
        .sl .sl-navhead { padding: 16px 0; }
        .sl .sl-navhead .sl-k { display: none; }
        .sl .sl-shelves .sl-k { display: block; flex-basis: 100%; }
        .sl .sl-voc { margin: 14px 0; }
        .sl .sl-vocbody { display: grid; grid-template-columns: 1fr 1fr; gap: 9px; margin-bottom: 6px; }
        .sl .sl-vrow { display: block; border: none; padding-bottom: 0; }
        .sl .sl-vrow .sl-sample { display: block; font-size: 16px; margin-top: 8px; }
        .sl .sl-vrow small { display: block; margin: 2px 0; font-size: 12px; }
        .sl .sl-hint { display: none; }
        .sl .sl-story { font-size: 30px; gap: 1px; }
        .sl .sl-row { line-height: 2.1; min-height: 1.8em; }
        .sl.sl-page .sl-story .sl-word { padding: 0 .05em; }   /* a little air between words */
        .sl .sl-row .sl-pun { display: inline; }
        .sl .sl-h2 { font-size: 30px; }
        .sl .sl-end button { padding: 9px 11px; }
        .sl .sl-controls { padding: 12px 0; }
        .sl .sl-crumbs button { padding: 8px; font-size: 12px; }
        .sl .sl-def { bottom: 12px; }
    }

    @media screen and (max-width: 590px) {
        .sl .sl-grid { grid-template-columns: 1fr; gap: 24px; }
        .sl .sl-frame { padding-left: 12px; padding-right: 12px; }
        .sl .sl-levels { gap: 6px; font-size: 13px; }
        .sl .sl-levels .sl-readtoggle { margin-left: 0; }
        .sl .sl-levels a, .sl .sl-levels button { padding: 8px 9px; }
        .sl .sl-levels button::after { padding: 5px 8px; font-size: 11px; }
        .sl .sl-filters { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); font-size: 14px; }
        .sl .sl-filters input { grid-column: 1 / -1; width: 100%; }
        .sl .sl-controls { gap: 10px; }
        .sl .sl-controls .sl-h2 { flex: 1; min-width: 0; }
        .sl .sl-switch { gap: 9px; }
        .sl .sl-pick { flex-direction: column; align-items: flex-end; gap: 5px; font-size: 10px; }
        .sl .sl-pick-track { height: 34px; border-radius: 17px; }   /* taller to tap */
        .sl .sl-pick-track::before, .sl .sl-pick-track span { height: 28px; border-radius: 14px; }
        .sl .sl-h1 { font-size: 27px; }
        .sl .sl-end button { font-size: 13px; padding: 10px; }
        .sl .sl-end .sl-chapters button { padding: 0; }
        .sl .sl-def { max-height: 45vh; overflow: auto; }
        .sl rt { font-size: .48em; }
    }

    /* ───────────── print sheets ─────────────
       Two US Letter sheets per chapter. The sheet rules are not inside
       @media print, so the page can measure a sheet before printing. */
    .sl.sl-print.is-measuring { display: block; position: absolute; left: -200in; top: 0; visibility: hidden; }

    .sl .sl-sheet {
        width: 8.5in; height: 11in; padding: .46in .58in; overflow: hidden;
        background: #fff; color: #000; --sl-red: #c00; --sl-ink: #000;
        break-after: page; break-inside: avoid;
    }
    .sl .sl-sheet:last-child { break-after: auto; }
    .sl .sl-sheet .sl-cn, .sl .sl-sheet .sl-k, .sl .sl-sheet rt { color: #000; }
    .sl .sl-sheet .sl-navhead { padding: 4px 0 14px; border-bottom: 1px solid #bbb; gap: 10px; flex-wrap: nowrap; }
    .sl .sl-sheet .sl-h1 { font-size: 31px; display: flex; align-items: center; gap: 6px; white-space: nowrap; }
    .sl .sl-sheet .sl-h1-zh, .sl .sl-sheet .sl-h1-zh.sl-cn { display: inline-block; font-size: 19px; color: #000; padding-left: 12px; }
    .sl .sl-sheet .sl-h2 { font-size: 22px; white-space: nowrap; }
    .sl .sl-sheet .sl-k { padding-top: 9px; }
    .sl .sl-sheet .sl-art { width: 100%; height: 3.12in; aspect-ratio: auto; max-width: 100%; object-fit: cover; border-radius: 0; margin-top: 12px; print-color-adjust: exact; -webkit-print-color-adjust: exact; }
    .sl .sl-sheet .sl-voc { margin: 12px 0 4px; }
    .sl .sl-sheet .sl-vocbody { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin: 0; }
    .sl .sl-sheet .sl-vrow { display: block; padding: 10px 0 12px; margin: 0; border-bottom: 1px solid var(--sl-line); }
    .sl .sl-sheet .sl-vrow small { display: inline; font-size: 13px; margin: 0 0 0 10px; }
    .sl .sl-sheet .sl-vrow .sl-sample { display: block; font-size: 18px; margin-top: 7px; }
    .sl .sl-sheet .sl-story { font-size: 20pt; gap: 6px; padding: 8px 0 6px; }
    /* A line that is too long wraps at full size; the text only gets smaller
       when the chapter would not fit on its page (fitSheets() in _script). */
    .sl .sl-sheet .sl-row { font-size: var(--sl-fs, 20pt); line-height: 1.95; min-height: 0; }
    .sl .sl-sheet .sl-row .sl-pun { display: inline-block; flex: none; width: .68em; }
    .sl .sl-sheet .sl-word { background: #fff; cursor: default; }
    .sl .sl-sheet-all .sl-story { margin-top: 20px; }
    .sl .sl-sheet-all .sl-row { line-height: 2.5; }
    .sl .sl-sheet .sl-trans { padding: 14px 0; border-top: 1px solid #999; font: 14.5pt/1.35 Georgia, serif; }

    /* A signed-in reader's new words, on paper. */
    .sl .sl-sheet[data-pinyin="new"] .sl-new rt { display: revert; }
    .sl .sl-sheet[data-pinyin="new"] .sl-new, .sl .sl-sheet[data-pinyin="new"] .sl-new rt,
    .sl .sl-sheet[data-pinyin="all"] .sl-new, .sl .sl-sheet[data-pinyin="all"] .sl-new rt { color: var(--sl-red); }

    /* A chapter too long for one sheet at the smallest size is allowed
       to run on to a further page rather than being cut off. */
    .sl .sl-sheet.is-long { height: auto; min-height: 11in; overflow: visible; break-inside: auto; }

    @page { size: letter; margin: 0; }

    @media print {
        /* The app's own chrome, the same way its other reading pages hide it. */
        nav, header, #loading-modal, .no-print { display: none !important; }
        body, body > div { background: #fff !important; }
        .sl.sl-page { display: none !important; }
        .sl.sl-print, .sl.sl-print.is-measuring { display: block; position: static; visibility: visible; }
    }
</style>
