{{--
    News styles ("Chinese Reader Classic").

    News's own copy: it started from the Storybook Library's styles and is
    changed here only. Nothing is shared between the two.

    Kept in the page, not in app.css / Tailwind:
      - the look is this feature's own (white page, red 读 seal, serif
        titles, fine rules) and is used nowhere else;
      - the page works without running `npm run build`;
      - the print rules (@page, hide-everything-else) can only ever apply
        to these pages.

    Every selector starts at .na (the wrapper these pages put around
    their content) and every class is prefixed na-, so nothing leaks into
    or out of the app. The pages sit inside the app's own layout: its nav
    bar and page header are untouched.

    Pinyin is always in the HTML (<ruby>字<rt>zì</rt></ruby>) and hidden
    by default. A data-pinyin attribute decides what shows: "all" = every
    word; no attribute or "none" = hidden. On screen it sits on the .na
    wrapper itself; on a print sheet it sits on the sheet.
--}}
<style>
    .na, .na *, .na *::before, .na *::after { box-sizing: border-box; }
    .na [hidden], .na [x-cloak] { display: none !important; }

    .na {
        color: #192d2a; font-size: 15px; line-height: normal;
        --na-red: #b6201b; --na-line: #deddd5; --na-ink: #142e29; --na-muted: #576762;
        --na-han: "Songti SC", "Noto Serif CJK SC", "SimSun", "Noto Serif SC", serif;
    }

    .na a { color: inherit; text-decoration: none; }
    .na button, .na select {
        cursor: pointer; font: inherit; color: inherit; background: #fff;
        border: 1px solid var(--na-line); border-radius: 6px; padding: 9px 14px;
    }
    .na select { -webkit-appearance: menulist; appearance: auto; background-image: none; line-height: normal; }
    .na select:focus, .na input:focus { box-shadow: none; border-color: #8a978f; }
    .na button:hover, .na select:hover { border-color: #8a978f; }
    .na button:disabled { opacity: .35; cursor: default; }
    .na .na-word:focus-visible, .na button:focus-visible, .na a:focus-visible,
    .na select:focus-visible, .na input:focus-visible { outline: 2px solid #29665c; outline-offset: 3px; }
    .na .na-sr { position: absolute; width: 1px; height: 1px; margin: -1px; overflow: hidden; clip: rect(0 0 0 0); white-space: nowrap; }

    /* ───────────── frame, header, title row ───────────── */
    /* Same width as the app's nav bar (max-w-7xl) and the side padding its
       content pages use (px-2 / sm:px-6 / lg:px-8). */
    .na.na-page { max-width: 80rem; margin: 0 auto; padding: 20px 8px 64px; }
    @media (min-width: 640px) { .na.na-page { padding: 32px 24px 72px; } }
    @media (min-width: 1024px) { .na.na-page { padding: 40px 32px 80px; } }

    /* The app's white card (rounded-2xl bg-white shadow-sm ring-1 ring-gray-100). */
    .na .na-frame { background: #fff; border-radius: 16px; box-shadow: 0 1px 2px rgba(0, 0, 0, .05), 0 0 0 1px #f3f4f6; padding: 6px 48px 48px; }
    .na .na-navhead, .na .na-chapters, .na .na-controls, .na .na-end, .na .na-tools, .na .na-crumbs {
        display: flex; align-items: center; justify-content: space-between; gap: 9px;
    }
    .na .na-crumbs { padding: 0 8px 16px; font-size: 14px; }
    .na .na-crumbs a { color: #6b7280; }
    .na .na-crumbs a:hover { color: var(--na-red); }
    .na .na-crumbs button, .na .na-tools { font-size: 13px; }
    .na .na-filters, .na .na-meta { display: flex; align-items: center; gap: 16px; }
    .na .na-meta { font-size: 13px; color: var(--na-muted); }

    .na .na-navhead { padding: 28px 0 25px; }
    .na .na-h1 { font: normal 42px Georgia, serif; letter-spacing: -1px; margin: 0; overflow-wrap: anywhere; }
    .na .na-h1-zh, .na .na-h1-zh.na-cn { display: inline-block; font-size: 21px; letter-spacing: 0; padding-left: 12px; color: var(--na-muted); }
    .na .na-k { font-size: 11px; letter-spacing: 1.8px; text-transform: uppercase; font-weight: 650; color: #69746d; }
    .na .na-headline { min-width: 0; }
    .na .na-date { display: block; margin-top: 10px; font-size: 13px; color: var(--na-muted); }

    .na .na-chapters { flex-shrink: 0; }
    .na .na-chapters .na-k { padding-right: 6px; }
    .na .na-chapters button { border-radius: 50%; width: 34px; height: 34px; padding: 0; font-size: 14px; }
    .na .na-chapters button[aria-current="step"], .na .na-primary { background: var(--na-ink); color: #fff; border-color: var(--na-ink); }

    /* ───────────── pictures ───────────── */
    .na .na-art { width: 100%; display: block; aspect-ratio: 2.30; object-fit: cover; border-radius: 6px; }
    .na .na-art-missing {
        display: flex; align-items: center; justify-content: center; padding: 16px; text-align: center;
        background: #f6f5f0; border: 1px solid var(--na-line); color: #8a938d; font: italic 17px/1.35 Georgia, serif;
    }

    /* ───────────── Chinese text ───────────── */
    .na .na-cn { font-family: var(--na-han); color: #151a19; }
    .na .na-unit { display: inline-block; white-space: nowrap; vertical-align: baseline; }
    .na .na-word { display: inline-block; border-radius: 4px; line-height: 1.25; white-space: nowrap; letter-spacing: 0; vertical-align: baseline; }
    .na .na-word[data-na-word] { cursor: pointer; }
    .na .na-word[data-na-word]:hover, .na .na-word[data-na-word]:focus-visible { background: #f6e8cb; }
    .na .na-pun { vertical-align: baseline; line-height: 1.2; }
    .na ruby { ruby-align: center; }
    .na rt { display: none; font: normal .43em/1.25 system-ui, -apple-system, "Segoe UI", Roboto, sans-serif; color: #596a66; letter-spacing: 0; white-space: nowrap; padding: 0 .07em; }
    /* "revert" = as the browser normally shows <rt>. Not "ruby-text": Safari does not know it and keeps the pinyin hidden. */
    .na[data-pinyin="all"] rt, .na [data-pinyin="all"] rt { display: revert; }

    /* ───────────── reader ───────────── */
    .na .na-spread { display: grid; grid-template-columns: 46% 1fr; gap: 5%; }
    .na .na-voc { margin: 23px 0; }
    .na .na-vrow { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; align-items: center; padding: 12px 0; border-bottom: 1px solid var(--na-line); }
    .na .na-vrow small { font-size: 13px; margin-left: 10px; }
    .na .na-vrow .na-cn { font-size: 23px; }
    .na .na-vrow .na-sample { font-size: 18px; }
    .na .na-hint { color: #6a756e; font-size: 13px; line-height: 1.6; margin: 0; }

    .na .na-controls { border-bottom: 1px solid var(--na-line); padding-bottom: 13px; }
    .na .na-h2 { font-size: 29px; font-weight: 500; margin: 0; overflow-wrap: anywhere; }
    .na .na-tools select { padding: 6px 8px; font-size: 13px; max-width: 120px; }
    .na .na-controls-solo { justify-content: flex-end; }

    .na .na-text { font-size: clamp(20px, 2.15vw, 26px); display: flex; flex-direction: column; gap: 10px; padding: 16px 0 22px; }
    .na .na-row { min-height: 1.95em; line-height: 1.32; display: flex; align-items: baseline; flex-wrap: wrap; align-content: center; }
    .na .na-row ruby { line-height: 1.15; }
    .na .na-row rt { margin: 0 .05em; }
    .na .na-row .na-pun { display: inline-block; }

    .na .na-end { padding-top: 18px; border-top: 1px solid var(--na-line); font-size: 14px; }
    .na .na-trans { font: 18px/1.55 Georgia, serif; padding: 18px 0 55px; white-space: pre-line; }

    .na .na-def {
        position: fixed; bottom: 20px; left: 50%; transform: translateX(-50%); z-index: 2;
        width: min(430px, 95%); padding: 15px 20px; overflow-wrap: anywhere;
        background: #fff; color: #192d2a; border: 1px solid #bcbdb4; border-radius: 10px; box-shadow: 0 8px 35px #15221826;
    }
    .na .na-def b { font: 25px var(--na-han); }
    .na .na-def button { float: right; padding: 2px 8px; }
    .na .na-def .na-pron { margin-left: 12px; font-size: 16px; }
    .na .na-def div { margin-top: 6px; }

    /* ───────────── shelf ───────────── */
    .na .na-levels { display: flex; flex-shrink: 0; flex-wrap: wrap; align-items: center; gap: 7px; font-size: 14px; }
    .na .na-levels a, .na .na-levels button { font-size: inherit; line-height: normal; white-space: nowrap; padding: 8px 12px; border: 1px solid var(--na-line); border-radius: 6px; }
    .na .na-levels a:hover { border-color: #8a978f; }
    .na .na-levels a[aria-current="page"] { background: var(--na-ink); color: #fff; border-color: var(--na-ink); }
    .na .na-levels button { position: relative; cursor: default; color: #a3aaa6; background: #f6f6f3; }
    .na .na-levels button:hover { border-color: var(--na-line); }
    .na .na-levels button::after {
        content: attr(data-soon); position: absolute; left: 50%; transform: translateX(-50%); bottom: calc(100% + 7px); z-index: 5;
        padding: 6px 10px; border-radius: 6px; background: var(--na-ink); color: #fff; font-size: 12px;
        opacity: 0; visibility: hidden; pointer-events: none;
    }
    .na .na-levels button:hover::after, .na .na-levels button:focus::after { opacity: 1; visibility: visible; }
    .na .na-filters { gap: 9px; margin: 0; min-width: 0; }
    .na .na-filters input { font: inherit; color: inherit; background: #fff; border-radius: 6px; border: 1px solid var(--na-line); padding: 10px 13px; width: 255px; min-width: 0; }
    .na .na-grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 36px 24px; }
    .na .na-card { display: block; border-bottom: 1px solid var(--na-line); padding-bottom: 21px; }
    .na .na-card:hover .na-art { filter: brightness(.95); }
    .na .na-card:hover h2 { color: var(--na-red); }
    .na .na-meta { justify-content: space-between; margin: 15px 0 10px; font-size: 12px; }
    .na .na-card h2 { font: normal 28px Georgia, serif; letter-spacing: -.6px; margin: 0 0 4px; overflow-wrap: anywhere; }
    .na .na-card .na-cn { display: block; font-size: 21px; margin: 7px 0 0; }
    .na .na-card p { font-size: 14px; line-height: 1.6; color: var(--na-muted); margin: 10px 0 0; }
    .na .na-note { color: var(--na-muted); font-size: 15px; line-height: 1.6; margin: 8px 0 0; }
    .na .na-note a { text-decoration: underline; text-underline-offset: 4px; }
    .na .na-note-alone { padding-top: 40px; }
    .na .na-pager { display: flex; align-items: center; justify-content: center; gap: 16px; padding-top: 34px; font-size: 13px; color: var(--na-muted); }
    .na .na-pager a { border: 1px solid var(--na-line); border-radius: 6px; padding: 8px 13px; color: #192d2a; }
    .na .na-pager a:hover { border-color: #8a978f; }

    .na.na-print { display: none; }

    /* ───────────── smaller screens ───────────── */
    @media screen and (max-width: 980px) {
        .na .na-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .na .na-navhead { flex-wrap: wrap; row-gap: 14px; }
        .na .na-levels { flex-shrink: 1; }
        .na .na-filters { width: 100%; flex-wrap: wrap; }
        .na .na-filters input { flex: 1 1 200px; min-width: 0; }
    }

    @media screen and (max-width: 840px) {
        .na .na-spread { display: flex; flex-direction: column; }
        .na .na-frame, .na .na-crumbs { max-width: 612px; margin-left: auto; margin-right: auto; }
        .na .na-frame { padding: 2px 16px 28px; }
        .na .na-h1 { font-size: 28px; }
        .na .na-h1-zh, .na .na-h1-zh.na-cn { display: block; padding-left: 0; padding-top: 6px; font-size: 22px; color: #151a19; }
        .na .na-navhead { padding: 16px 0; }
        .na .na-navhead .na-k { display: none; }
        .na .na-chapters { gap: 5px; }
        .na .na-chapters button { width: 29px; height: 29px; }
        .na .na-voc { margin: 14px 0; }
        .na .na-vocbody { display: grid; grid-template-columns: 1fr 1fr; gap: 9px; margin-bottom: 6px; }
        .na .na-vrow { display: block; border: none; padding-bottom: 0; }
        .na .na-vrow .na-sample { display: block; font-size: 16px; margin-top: 8px; }
        .na .na-vrow small { display: block; margin: 2px 0; font-size: 12px; }
        .na .na-hint { display: none; }
        .na .na-text { font-size: 30px; gap: 1px; }
        .na .na-row { display: block; line-height: 2.12; min-height: 1.8em; }
        .na .na-row .na-pun { display: inline; }
        .na[data-pinyin="all"] .na-text .na-row { line-height: 2.45; }
        .na .na-h2 { font-size: 30px; }
        .na .na-tools { font-size: 12px; }
        .na .na-tools select { max-width: 109px; }
        .na .na-end button { padding: 9px 11px; }
        .na .na-controls { padding: 12px 0; }
        .na .na-crumbs button { padding: 8px; font-size: 12px; }
        .na .na-def { bottom: 12px; }
    }

    @media screen and (max-width: 590px) {
        .na .na-grid { grid-template-columns: 1fr; gap: 24px; }
        .na .na-frame { padding-left: 12px; padding-right: 12px; }
        .na .na-levels { gap: 6px; font-size: 13px; }
        .na .na-levels a, .na .na-levels button { padding: 8px 9px; }
        .na .na-levels button::after { padding: 5px 8px; font-size: 11px; }
        .na .na-filters { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); font-size: 14px; }
        .na .na-filters input { grid-column: 1 / -1; width: 100%; }
        .na .na-filters select { min-width: 0; padding: 9px 7px; font-size: 13px; }
        .na .na-controls { gap: 4px; flex-wrap: wrap; }
        .na .na-tools { gap: 4px; }
        .na .na-tools select { max-width: 108px; padding: 7px 5px; }
        .na .na-h1 { font-size: 27px; }
        .na .na-end { flex-wrap: wrap; }
        .na .na-end button { font-size: 13px; padding: 10px; }
        .na .na-def { max-height: 45vh; overflow: auto; }
        .na rt { font-size: .48em; }
        .na[data-pinyin="all"] .na-text .na-row { line-height: 2.55; }
    }

    @media screen and (max-width: 415px) {
        .na .na-tools { font-size: 0; }
        .na .na-controls-solo .na-tools { font-size: 12px; }
        .na .na-controls .na-h2 { max-width: 63%; }
    }

    /* ───────────── print sheets ─────────────
       Two US Letter sheets per chapter. The sheet rules are not inside
       @media print, so the page can measure a sheet before printing. */
    .na.na-print.is-measuring { display: block; position: absolute; left: -200in; top: 0; visibility: hidden; }

    .na .na-sheet {
        width: 8.5in; height: 11in; padding: .46in .58in; overflow: hidden;
        background: #fff; color: #000; --na-red: #c00; --na-ink: #000;
        break-after: page; break-inside: avoid;
    }
    .na .na-sheet:last-child { break-after: auto; }
    .na .na-sheet .na-cn, .na .na-sheet .na-k, .na .na-sheet rt { color: #000; }
    .na .na-sheet .na-navhead { padding: 4px 0 14px; border-bottom: 1px solid #bbb; gap: 10px; flex-wrap: nowrap; }
    .na .na-sheet .na-h1 { font-size: 31px; display: flex; align-items: center; gap: 6px; white-space: nowrap; }
    .na .na-sheet .na-h1-zh, .na .na-sheet .na-h1-zh.na-cn { display: inline-block; font-size: 19px; color: #000; padding: 0 0 0 12px; }
    .na .na-sheet .na-h2 { font-size: 22px; white-space: nowrap; }
    .na .na-sheet .na-k { padding-top: 9px; }
    .na .na-sheet .na-art { width: 100%; height: 3.12in; aspect-ratio: auto; max-width: 100%; object-fit: cover; border-radius: 0; margin-top: 12px; print-color-adjust: exact; -webkit-print-color-adjust: exact; }
    .na .na-sheet .na-voc { margin: 12px 0 4px; }
    .na .na-sheet .na-vocbody { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin: 0; }
    .na .na-sheet .na-vrow { display: block; padding: 10px 0 12px; margin: 0; border-bottom: 1px solid var(--na-line); }
    .na .na-sheet .na-vrow small { display: inline; font-size: 13px; margin: 0 0 0 10px; }
    .na .na-sheet .na-vrow .na-sample { display: block; font-size: 18px; margin-top: 7px; }
    .na .na-sheet .na-text { font-size: 20pt; gap: 6px; padding: 8px 0 6px; }
    .na .na-sheet .na-row { display: flex; font-size: var(--na-fs, 20pt); min-height: 1.85em; line-height: 1.24; flex-wrap: nowrap; align-items: baseline; align-content: center; }
    .na .na-sheet .na-row .na-unit { flex-shrink: 0; }
    .na .na-sheet .na-row .na-pun { display: inline-block; flex: none; width: .68em; }
    .na .na-sheet .na-word { background: #fff; cursor: default; }
    .na .na-sheet-all .na-text { margin-top: 20px; }
    .na .na-sheet-all .na-row { min-height: 2.55em; padding-top: .43em; }
    .na .na-sheet .na-trans { padding: 14px 0; border-top: 1px solid #999; font: 14.5pt/1.35 Georgia, serif; }

    /* A chapter too long for one sheet at the smallest size is allowed
       to run on to a further page rather than being cut off. */
    .na .na-sheet.is-long { height: auto; min-height: 11in; overflow: visible; break-inside: auto; }
    .na .na-sheet.is-long .na-row { flex-wrap: wrap; }

    @page { size: letter; margin: 0; }

    @media print {
        /* The app's own chrome, the same way its other reading pages hide it. */
        nav, header, #loading-modal, .no-print { display: none !important; }
        body, body > div { background: #fff !important; }
        .na.na-page { display: none !important; }
        .na.na-print, .na.na-print.is-measuring { display: block; position: static; visibility: visible; }
    }
</style>
