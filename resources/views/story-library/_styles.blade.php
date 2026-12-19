{{--
    Storybook Library styles ("Chinese Reader Classic").

    Kept in the page, not in app.css / Tailwind:
      - the look is this feature's own (white page, red 读 seal, serif
        titles, fine rules) and is used nowhere else;
      - the page works without running `npm run build`;
      - the print rules (@page, hide-everything-else) can only ever apply
        to these pages.

    Every selector starts at .sl (the <body> class of these pages) and
    every class is prefixed sl-, so nothing leaks into or out of the app.

    Pinyin is always in the HTML (<ruby>字<rt>zì</rt></ruby>) and hidden
    by default. A data-pinyin attribute on a container decides what shows:
    "all" = every word. No attribute or "none" = hidden.
--}}
<style>
    .sl, .sl *, .sl *::before, .sl *::after { box-sizing: border-box; }
    .sl [hidden], .sl [x-cloak] { display: none !important; }

    body.sl {
        margin: 0; color: #192d2a; background: #fff;
        font: 15px system-ui, -apple-system, "Segoe UI", Roboto, sans-serif;
        --sl-red: #b6201b; --sl-line: #deddd5; --sl-ink: #142e29; --sl-muted: #576762;
        --sl-han: "Songti SC", "Noto Serif CJK SC", "SimSun", "Noto Serif SC", serif;
        -webkit-text-size-adjust: 100%;
    }

    .sl a { color: inherit; text-decoration: none; }
    .sl button, .sl select {
        cursor: pointer; font: inherit; color: inherit; background: #fff;
        border: 1px solid var(--sl-line); border-radius: 6px; padding: 9px 14px;
    }
    .sl button:hover, .sl select:hover { border-color: #8a978f; }
    .sl button:disabled { opacity: .35; cursor: default; }
    .sl .sl-word:focus-visible, .sl button:focus-visible, .sl a:focus-visible,
    .sl select:focus-visible, .sl input:focus-visible { outline: 2px solid #29665c; outline-offset: 3px; }
    .sl .sl-sr { position: absolute; width: 1px; height: 1px; margin: -1px; overflow: hidden; clip: rect(0 0 0 0); white-space: nowrap; }

    /* ───────────── frame, header, title row ───────────── */
    .sl .sl-frame { max-width: 1200px; padding: 0 4% 64px; margin: auto; }
    .sl .sl-header, .sl .sl-navhead, .sl .sl-chapters, .sl .sl-controls, .sl .sl-end, .sl .sl-tools {
        display: flex; align-items: center; justify-content: space-between; gap: 9px;
    }
    .sl .sl-header { padding: 18px 0; border-bottom: 1px solid var(--sl-line); }
    .sl .sl-header button, .sl .sl-tools { font-size: 13px; }
    .sl .sl-brand { font: bold 20px Georgia, serif; letter-spacing: -.6px; display: flex; align-items: center; gap: 10px; color: #192d2a; }
    .sl .sl-seal { background: var(--sl-red); color: #fff; border-radius: 5px; padding: 5px; font: 19px serif; letter-spacing: 0; }
    .sl .sl-actions, .sl .sl-filters, .sl .sl-meta { display: flex; align-items: center; gap: 16px; }
    .sl .sl-actions a, .sl .sl-meta, .sl .sl-shelfcount { font-size: 13px; color: var(--sl-muted); }
    .sl .sl-actions a:hover { text-decoration: underline; }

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
    .sl [data-pinyin="all"] rt { display: ruby-text; }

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
    .sl .sl-tools select { padding: 6px 8px; font-size: 13px; max-width: 120px; }

    .sl .sl-story { font-size: clamp(20px, 2.15vw, 26px); display: flex; flex-direction: column; gap: 10px; padding: 16px 0 22px; }
    .sl .sl-row { min-height: 1.95em; line-height: 1.32; display: flex; align-items: baseline; flex-wrap: wrap; align-content: center; }
    .sl .sl-row ruby { line-height: 1.15; }
    .sl .sl-row rt { margin: 0 .05em; }
    .sl .sl-row .sl-pun { display: inline-block; }

    .sl .sl-end { padding-top: 18px; border-top: 1px solid var(--sl-line); font-size: 14px; }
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

    /* ───────────── shelf ───────────── */
    .sl .sl-filters { gap: 9px; margin: 0; }
    .sl .sl-filters input { font: inherit; color: inherit; background: #fff; border-radius: 6px; border: 1px solid var(--sl-line); padding: 10px 13px; width: 255px; }
    .sl .sl-grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 36px 24px; }
    .sl .sl-card { display: block; border-bottom: 1px solid var(--sl-line); padding-bottom: 21px; }
    .sl .sl-card:hover .sl-art { filter: brightness(.95); }
    .sl .sl-card:hover h2 { color: var(--sl-red); }
    .sl .sl-meta { justify-content: space-between; margin: 15px 0 10px; font-size: 12px; }
    .sl .sl-card h2 { font: normal 28px Georgia, serif; letter-spacing: -.6px; margin: 0 0 4px; overflow-wrap: anywhere; }
    .sl .sl-card .sl-cn { display: block; font-size: 21px; margin: 7px 0 0; }
    .sl .sl-card p { font-size: 14px; line-height: 1.6; color: var(--sl-muted); margin: 10px 0 0; }
    .sl .sl-note { color: var(--sl-muted); font-size: 15px; line-height: 1.6; margin: 8px 0 0; }
    .sl .sl-note a { text-decoration: underline; text-underline-offset: 4px; }
    .sl .sl-pager { display: flex; align-items: center; justify-content: center; gap: 16px; padding-top: 34px; font-size: 13px; color: var(--sl-muted); }
    .sl .sl-pager a { border: 1px solid var(--sl-line); border-radius: 6px; padding: 8px 13px; color: #192d2a; }
    .sl .sl-pager a:hover { border-color: #8a978f; }
    .sl .sl-foot { padding-top: 44px; font-size: 13px; color: var(--sl-muted); }
    .sl .sl-foot a:hover { text-decoration: underline; }

    .sl .sl-print { display: none; }

    /* ───────────── smaller screens ───────────── */
    @media screen and (max-width: 980px) {
        .sl .sl-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .sl .sl-navhead { flex-wrap: wrap; row-gap: 14px; }
        .sl .sl-filters { width: 100%; flex-wrap: wrap; }
        .sl .sl-filters input { flex: 1 1 200px; min-width: 0; }
    }

    @media screen and (max-width: 840px) {
        .sl .sl-spread { display: flex; flex-direction: column; }
        .sl .sl-frame { max-width: 580px; }
        .sl .sl-header { padding: 12px 0; }
        .sl .sl-brand { font-size: 17px; }
        .sl .sl-h1 { font-size: 28px; }
        .sl .sl-h1-zh, .sl .sl-h1-zh.sl-cn { display: none; }
        .sl .sl-navhead { padding: 16px 0; }
        .sl .sl-navhead .sl-k { display: none; }
        .sl .sl-chapters { gap: 5px; }
        .sl .sl-chapters button { width: 29px; height: 29px; }
        .sl .sl-voc { margin: 14px 0; }
        .sl .sl-vocbody { display: grid; grid-template-columns: 1fr 1fr; gap: 9px; margin-bottom: 6px; }
        .sl .sl-vrow { display: block; border: none; padding-bottom: 0; }
        .sl .sl-vrow .sl-sample { display: block; font-size: 16px; margin-top: 8px; }
        .sl .sl-vrow small { display: block; margin: 2px 0; font-size: 12px; }
        .sl .sl-hint { display: none; }
        .sl .sl-story { font-size: clamp(19px, 4.6vw, 24px); gap: 1px; }
        .sl .sl-row { display: block; line-height: 2.12; min-height: 1.8em; }
        .sl .sl-row .sl-pun { display: inline; }
        .sl [data-pinyin="all"] .sl-story .sl-row { line-height: 2.45; }
        .sl .sl-h2 { font-size: 24px; }
        .sl .sl-tools { font-size: 12px; }
        .sl .sl-tools select { max-width: 109px; }
        .sl .sl-end button { padding: 9px 11px; }
        .sl .sl-controls { padding: 12px 0; }
        .sl .sl-actions { gap: 9px; }
        .sl .sl-actions button { padding: 8px; font-size: 12px; }
        .sl .sl-def { bottom: 12px; }
    }

    @media screen and (max-width: 590px) {
        .sl .sl-grid { grid-template-columns: 1fr; gap: 24px; }
        .sl .sl-shelfcount { max-width: 105px; text-align: right; font-size: 12px; }
        .sl .sl-filters { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); font-size: 14px; }
        .sl .sl-filters input { grid-column: 1 / -1; width: 100%; }
        .sl .sl-filters select { min-width: 0; padding: 9px 7px; font-size: 13px; }
        .sl .sl-actions a { font-size: 12px; }
        .sl .sl-header { flex-wrap: wrap; }
        .sl .sl-controls { gap: 4px; flex-wrap: wrap; }
        .sl .sl-tools { gap: 4px; }
        .sl .sl-tools select { max-width: 108px; padding: 7px 5px; }
        .sl .sl-h1 { font-size: 27px; }
        .sl .sl-h2 { font-size: 21px; }
        .sl .sl-end { flex-wrap: wrap; }
        .sl .sl-end button { font-size: 13px; padding: 10px; }
        .sl .sl-def { max-height: 45vh; overflow: auto; }
        .sl rt { font-size: .48em; }
        .sl [data-pinyin="all"] .sl-story .sl-row { line-height: 2.55; }
    }

    @media screen and (max-width: 415px) {
        .sl .sl-actions { flex: 1; justify-content: flex-end; }
        .sl .sl-actions a { display: none; }
        .sl .sl-tools { font-size: 0; }
        .sl .sl-controls .sl-h2 { max-width: 63%; }
    }

    /* ───────────── print sheets ─────────────
       Two US Letter sheets per chapter. The sheet rules are not inside
       @media print, so the page can measure a sheet before printing. */
    .sl .sl-print.is-measuring { display: block; position: absolute; left: -200in; top: 0; visibility: hidden; }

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
    .sl .sl-sheet .sl-row { display: flex; font-size: var(--sl-fs, 20pt); min-height: 1.85em; line-height: 1.24; flex-wrap: nowrap; align-items: baseline; align-content: center; }
    .sl .sl-sheet .sl-row .sl-unit { flex-shrink: 0; }
    .sl .sl-sheet .sl-row .sl-pun { display: inline-block; flex: none; width: .68em; }
    .sl .sl-sheet .sl-word { background: #fff; cursor: default; }
    .sl .sl-sheet-all .sl-story { margin-top: 20px; }
    .sl .sl-sheet-all .sl-row { min-height: 2.55em; padding-top: .43em; }
    .sl .sl-sheet .sl-trans { padding: 14px 0; border-top: 1px solid #999; font: 14.5pt/1.35 Georgia, serif; }

    /* A chapter too long for one sheet at the smallest size is allowed
       to run on to a further page rather than being cut off. */
    .sl .sl-sheet.is-long { height: auto; min-height: 11in; overflow: visible; break-inside: auto; }
    .sl .sl-sheet.is-long .sl-row { flex-wrap: wrap; }

    @page { size: letter; margin: 0; }

    @media print {
        body.sl { background: #fff; }
        .sl .sl-frame, .sl .sl-def { display: none !important; }
        .sl .sl-print, .sl .sl-print.is-measuring { display: block; position: static; visibility: visible; }
    }
</style>
