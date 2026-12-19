{{--
    Storybook page styles.

    Kept in the page (not in app.css / Tailwind classes) on purpose:
      - the page works without running `npm run build` (public/build is
        committed, so new Tailwind classes would need a rebuild);
      - the palette and type follow the Storybook interface design, which
        is its own look and is used nowhere else;
      - the print rules (@page, hide-everything-else) apply to this page
        only and cannot change how any other page prints.

    Every class is prefixed sb- so nothing collides with the app's styles.
--}}
<style>
    [x-cloak] { display: none !important; }

    .sb, .sb-print {
        --teal: #006858; --teal-dark: #00594b; --line: #dce3df; --ink: #142925;
        --muted: #586963; --soft: #edf7f3; --red: #cc0000;
        --serif: Lora, Georgia, 'Times New Roman', serif;
        --sans: Inter, Figtree, ui-sans-serif, system-ui, -apple-system, 'Segoe UI', Roboto, Arial, sans-serif;
        --pinyin: Inter, 'DejaVu Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Arial, sans-serif;
        --han: 'Noto Serif SC', 'Noto Serif CJK SC', 'Songti SC', STSong, serif;
    }

    .sb {
        background: #fff; color: var(--ink); min-height: calc(100vh - 65px);
        font-family: var(--sans); font-size: 17px; line-height: 1.5; letter-spacing: -.012em;
    }
    .sb *, .sb *::before, .sb *::after { box-sizing: border-box; }

    /* ───────────── shared pieces ───────────── */
    .sb-wrap { max-width: 1196px; margin: 0 auto; padding: 44px 24px 72px; }
    .sb-eyebrow { display: flex; align-items: center; gap: 11px; font-size: 13px; font-weight: 700; letter-spacing: 2px; color: var(--teal); text-transform: uppercase; }
    .sb-eyebrow::before { content: ''; display: inline-block; width: 30px; height: 2px; background: currentColor; }
    .sb-ico { width: 1.22em; height: 1.22em; display: block; flex: none; fill: none; stroke: currentColor; stroke-width: 1.85; stroke-linecap: round; stroke-linejoin: round; }

    .sb-btn {
        display: inline-flex; align-items: center; justify-content: center; gap: 10px; height: 49px; padding: 0 20px;
        border-radius: 10px; border: 1.5px solid #c6d1cc; background: #fff; color: var(--ink);
        font: 600 16px/1 var(--sans); letter-spacing: -.012em; white-space: nowrap; cursor: pointer; text-decoration: none;
        transition: background-color .12s, border-color .12s;
    }
    .sb-btn:hover { border-color: #9fb1aa; background: #f7faf9; }
    .sb-btn-primary { color: #fff; background: var(--teal); border-color: var(--teal); }
    .sb-btn-primary:hover { background: var(--teal-dark); border-color: var(--teal-dark); }
    .sb-btn.is-on { background: #e7f6ef; border-color: #b3d9ca; color: var(--teal); }
    .sb-btn[disabled] { opacity: .45; cursor: not-allowed; }
    .sb-btn:focus-visible, .sb-link:focus-visible, .sb-mode:focus-visible, .sb-back:focus-visible, .sb-close:focus-visible, .sb-chip button:focus-visible {
        outline: 3px solid #7fc4b2; outline-offset: 2px;
    }
    .sb-link { display: inline-flex; align-items: center; gap: 7px; color: var(--teal); font: 600 15px/1.3 var(--sans); background: none; border: 0; padding: 0; cursor: pointer; text-decoration: none; }
    .sb-link:hover { text-decoration: underline; }
    .sb-muted { color: var(--muted); font-weight: 400; }
    .sb-small { font-size: 15px; line-height: 1.54; }
    .sb-between { display: flex; align-items: center; justify-content: space-between; gap: 12px; }
    .sb-box { border: 1px solid #d3dfd9; border-radius: 18px; padding: 30px 29px; background: #fff; }
    .sb-sep { border: 0; border-top: 1px solid var(--line); margin: 26px 0; }
    .sb-footnote { display: flex; align-items: flex-start; gap: 8px; color: #526660; font-size: 14.5px; line-height: 1.5; }
    .sb-footnote .sb-ico { margin-top: 2px; }
    .sb-alert { border: 1px solid #efc7c7; background: #fdf3f3; color: #7a1f1f; border-radius: 12px; padding: 14px 16px; font-size: 15.5px; line-height: 1.5; }
    .sb-alert small { display: block; margin-top: 6px; font-size: 13px; color: #8a4040; word-break: break-word; }
    .sb-alert .sb-btn { height: 40px; margin-top: 12px; font-size: 15px; }
    .sb-notice { border: 1px solid #cfe3db; background: var(--soft); color: #14483c; border-radius: 12px; padding: 14px 16px; font-size: 15.5px; line-height: 1.5; }
    .sb-notice .sb-link { white-space: nowrap; }
    .sb-sr { position: absolute; width: 1px; height: 1px; padding: 0; margin: -1px; overflow: hidden; clip: rect(0, 0, 0, 0); white-space: nowrap; border: 0; }
    .sb-spin { width: 18px; height: 18px; border: 2.5px solid rgba(255, 255, 255, .4); border-top-color: #fff; border-radius: 50%; animation: sb-spin .8s linear infinite; flex: none; }
    @keyframes sb-spin { to { transform: rotate(360deg); } }

    /* ───────────── create form ───────────── */
    .sb-h1 { font: 700 54px/1.18 var(--serif); letter-spacing: -.043em; margin-top: 12px; color: var(--ink); }
    .sb-lead { font-size: 19px; line-height: 1.52; color: var(--muted); margin-top: 13px; }
    .sb-columns { display: grid; grid-template-columns: minmax(0, 676px) minmax(0, 390px); justify-content: space-between; gap: 48px; margin-top: 52px; align-items: start; }
    .sb-field + .sb-field { margin-top: 35px; }
    .sb-label { display: flex; align-items: center; gap: 10px; font-weight: 700; font-size: 19px; letter-spacing: -.024em; }
    .sb-label .sb-muted { font-size: 15px; letter-spacing: -.006em; }
    .sb-textarea-wrap { position: relative; margin-top: 14px; }
    .sb .sb-textarea {
        display: block; width: 100%; height: 130px; resize: none; padding: 17px 19px 34px; border-radius: 12px;
        border: 1.5px solid #bfcfc8; font: 400 19px/1.53 var(--sans); letter-spacing: -.012em; color: #182822; background: #fff; box-shadow: none;
    }
    .sb .sb-textarea:focus { border-color: var(--teal); outline: none; box-shadow: 0 0 0 3px rgba(0, 104, 88, .16); }
    .sb .sb-textarea::placeholder { color: #8a9892; }
    .sb-counter { position: absolute; bottom: 13px; right: 18px; font-size: 14px; color: #65746e; font-variant-numeric: tabular-nums; pointer-events: none; }
    .sb-options { display: flex; gap: 15px; margin-top: 14px; }
    .sb-choice { position: relative; display: flex; align-items: flex-start; gap: 13px; flex: 1; min-height: 104px; padding: 20px 17px; border-radius: 12px; border: 1.5px solid #c9d3ce; background: #fff; cursor: pointer; }
    .sb-choice.is-active { border: 2px solid var(--teal); padding: 19.5px 16.5px; background: #f2faf7; }
    .sb .sb-choice input { position: absolute; opacity: 0; width: 1px; height: 1px; margin: 0; }
    .sb-choice:focus-within { outline: 3px solid #7fc4b2; outline-offset: 2px; }
    .sb-radio { width: 19px; height: 19px; border-radius: 50%; border: 1.5px solid #9eaea7; margin-top: 2px; flex: none; background: #fff; }
    .sb-choice.is-active .sb-radio { border: 5.5px solid var(--teal); }
    .sb-choice strong { display: block; font-size: 18px; letter-spacing: -.025em; line-height: 1.3; }
    .sb-choice .sb-small { display: block; margin-top: 9px; }
    .sb-slot { display: flex; flex-wrap: wrap; align-items: center; gap: 9px; margin-top: 14px; border-radius: 11px; border: 1.5px solid #bfccc7; padding: 10px 12px; min-height: 62px; background: #fff; cursor: text; }
    .sb-slot:focus-within { border-color: var(--teal); box-shadow: 0 0 0 3px rgba(0, 104, 88, .16); }
    .sb-chip { display: inline-flex; align-items: center; gap: 9px; background: #e7f3ed; border-radius: 7px; padding: 5px 10px; color: #14483c; font: 500 18px/1.4 'Noto Sans SC', 'PingFang SC', 'Noto Sans CJK SC', 'Microsoft YaHei', sans-serif; letter-spacing: 0; }
    .sb-chip button { background: none; border: 0; padding: 0; color: inherit; cursor: pointer; display: flex; border-radius: 4px; }
    .sb-chip .sb-ico { width: 15px; height: 15px; }
    .sb-add { display: flex; align-items: center; gap: 8px; color: #6b7871; font-size: 16px; margin-left: 4px; flex: 1; min-width: 130px; }
    .sb .sb-add input { border: 0; outline: 0; box-shadow: none; background: transparent; padding: 4px 0; font: 400 16px/1.4 var(--sans); color: var(--ink); width: 100%; min-width: 0; }
    .sb .sb-add input:focus { border: 0; outline: 0; box-shadow: none; }
    .sb .sb-add input::placeholder { color: #6b7871; }
    .sb-help { color: var(--muted); font-size: 15px; line-height: 1.48; margin-top: 10px; }
    .sb-fielderr { color: #b42318; font-size: 15px; line-height: 1.48; margin-top: 10px; }
    .sb-generate { width: 100%; height: 59px; margin-top: 36px; font-size: 18px; gap: 13px; }
    .sb-busy { text-align: center; color: var(--muted); font-size: 15px; line-height: 1.5; margin-top: 14px; }
    .sb-form .sb-footnote { justify-content: center; margin-top: 17px; }
    .sb-form .sb-alert, .sb-form .sb-notice { margin-bottom: 28px; }
    .sb-form .sb-alert.sb-after { margin: 20px 0 0; }
    .sb-profile h2 { font: 700 25px/1.27 var(--serif); letter-spacing: -.03em; }
    .sb-counts { display: flex; gap: 22px; margin-top: 26px; }
    .sb-counts > div { flex: 1; }
    .sb-counts > div + div { border-left: 1px solid var(--line); padding-left: 25px; }
    .sb-bignum { color: var(--teal); font: 700 36px/1.12 var(--serif); letter-spacing: -.035em; margin-bottom: 7px; }
    .sb-profile .sb-link { margin-top: 20px; }
    .sb-profile h3 { font-size: 17px; font-weight: 700; letter-spacing: -.02em; line-height: 1.4; }
    .sb-example { margin: 17px 0 16px; font-size: 30px; }
    .sb-paragraph { line-height: 1.6; color: var(--muted); font-size: 16px; }
    .sb-paragraph .sb-redtext { color: var(--red); }
    .sb-row { display: flex; align-items: center; gap: 10px; }
    .sb-level { display: none; }

    /* ───────────── reader ───────────── */
    .sb-rhead { display: flex; align-items: flex-start; justify-content: space-between; gap: 20px; }
    .sb-rtitle { display: flex; align-items: flex-end; flex-wrap: wrap; gap: 6px 21px; font: 700 44px/1.18 var(--serif); letter-spacing: -.042em; margin-top: 7px; }
    .sb-rtitle-zh { font-size: 33px; font-weight: 500; letter-spacing: 0; border-left: 1px solid #ccd6d0; padding-left: 19px; padding-bottom: .12em; }
    .sb-hactions { display: flex; gap: 13px; margin-top: 18px; flex: none; }
    .sb-toolbar { display: flex; align-items: center; justify-content: space-between; gap: 16px; margin-top: 28px; padding: 13px 0; border-top: 1px solid var(--line); border-bottom: 1px solid var(--line); }
    .sb-ctl { display: flex; align-items: center; gap: 17px; color: #33473f; font-size: 16px; font-weight: 700; }
    .sb .sb-chapsel {
        -webkit-appearance: none; appearance: none; border: 0; background-color: transparent; box-shadow: none; border-radius: 6px;
        font: 700 16px/1.3 var(--sans); letter-spacing: -.012em; color: #33473f; padding: 6px 30px 6px 2px; cursor: pointer;
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%2333473f' stroke-width='1.85' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='m6 9 6 6 6-6'/%3E%3C/svg%3E");
        background-repeat: no-repeat; background-position: right 2px center; background-size: 20px 20px;
    }
    .sb .sb-chapsel:focus { outline: 3px solid #7fc4b2; outline-offset: 2px; box-shadow: none; }
    .sb-steps { display: flex; gap: 6px; }
    .sb-steps i { display: block; width: 34px; height: 5px; border-radius: 6px; background: #dce6e1; }
    .sb-steps i.is-on { background: var(--teal); }
    .sb-modes { display: flex; align-items: center; background: #f0f3f1; border-radius: 10px; padding: 4px; gap: 2px; }
    .sb-mode { display: flex; align-items: center; justify-content: center; padding: 0 18px; height: 38px; color: #465750; font: 500 15px/1 var(--sans); letter-spacing: -.012em; border: 1px solid transparent; border-radius: 7px; background: transparent; cursor: pointer; white-space: nowrap; }
    .sb-mode.is-on { background: #fff; border-color: #d4e0da; box-shadow: 0 1px 3px rgba(11, 63, 41, .06); color: var(--teal); font-weight: 700; }
    .sb-readcols { display: grid; grid-template-columns: minmax(0, 690px) minmax(0, 390px); justify-content: space-between; column-gap: 48px; margin-top: 33px; align-items: start; }
    .sb-reading { grid-column: 1; grid-row: 1; min-width: 0; }
    .sb-nextbar { grid-column: 1; grid-row: 2; display: flex; align-items: center; justify-content: space-between; gap: 12px; margin-top: 35px; padding-top: 20px; border-top: 1px solid var(--line); }
    .sb-aside { grid-column: 2; grid-row: 1 / span 2; display: flex; flex-direction: column; gap: 21px; min-width: 0; }
    .sb-chapter { display: flex; align-items: flex-end; flex-wrap: wrap; gap: 4px 17px; margin-bottom: 11px; }
    .sb-chapter-zh { font-size: 31px; font-weight: 600; }
    .sb-chapter-en { color: #5a6a64; font: italic 21px/1.3 var(--serif); padding-bottom: .22em; }
    .sb-passage { font-size: 30px; }
    .sb-passage .sb-line { padding-bottom: .1em; }
    .sb-back { display: inline-flex; align-items: center; gap: 8px; color: #5f6f69; font: 500 16px/1 var(--sans); background: none; border: 0; padding: 8px 4px; cursor: pointer; border-radius: 6px; }
    .sb-back[disabled] { color: #a9b3ae; cursor: default; }
    .sb-nextbar .sb-btn { height: 48px; }
    .sb-aside .sb-box { padding: 24px 27px; border-radius: 15px; }
    .sb-kicker { display: flex; align-items: center; gap: 9px; color: var(--teal); font-size: 13px; letter-spacing: 1.45px; font-weight: 700; text-transform: uppercase; }
    .sb-kicker .sb-ico { width: 20px; height: 20px; }
    .sb-close { background: none; border: 0; padding: 4px; color: #66756e; cursor: pointer; display: flex; border-radius: 6px; }
    .sb-term { display: flex; align-items: flex-end; flex-wrap: wrap; gap: 4px 17px; margin-top: 10px; }
    .sb-term-zh { font-size: 30px; font-weight: 600; }
    .sb-meaning { font-size: 18px; padding-bottom: .34em; }
    .sb-lookup-body p { margin-top: 15px; }
    .sb-note { margin-top: 20px; }
    .sb-note .sb-term { margin-top: 0; }
    .sb-note .sb-term-zh { font-size: 26px; }
    .sb-note .sb-meaning { font-size: 17px; }
    .sb-note-ex { font-size: 21px; margin-top: 11px; }
    .sb-vocab .sb-sep { margin: 20px 0; }
    .sb-translation { font: 400 18px/1.52 var(--serif); letter-spacing: -.014em; margin-top: 23px; color: #1a2b23; }
    .sb-translation p + p { margin-top: 13px; }
    .sb-reader .sb-alert, .sb-reader .sb-notice { margin-top: 18px; }
    .sb-aside .sb-footnote { padding: 0 5px; font-size: 14px; }
    .sb-copy { margin-top: 14px; font-size: 14px; font-weight: 500; }
    .sb-lbl-short { display: none; }

    /* ───────────── Chinese text: units, words, cells ─────────────
       (not scoped under .sb: the print sheets live outside it) */
    .sb-zh { font-family: var(--han); color: #080b0a; letter-spacing: 0; }
    .sb-line { display: block; line-height: 1; }
    .sb-unit { display: inline-flex; align-items: flex-end; white-space: nowrap; vertical-align: bottom; }
    .sb-part { display: inline-flex; align-items: flex-end; }
    .sb-plain { white-space: pre; line-height: 1.3; }
    .sb-word { display: inline-flex; align-items: flex-end; margin: 0 .055em 0 0; padding: 0; border: 0; background: none; font: inherit; color: inherit; letter-spacing: 0; border-radius: 5px; position: relative; text-align: center; }
    button.sb-word { cursor: pointer; -webkit-appearance: none; appearance: none; }
    button.sb-word:hover .sb-glyph { background: #eef6f2; }
    button.sb-word:focus-visible { outline: 2px solid #006858; outline-offset: 2px; }
    .sb-cell { display: flex; flex-direction: column; align-items: center; justify-content: flex-end; min-width: 1.07em; }
    .sb-glyph { line-height: 1.3; border-radius: 3px; }
    /* The pinyin row always keeps its height, so lines never jump when the
       mode changes. While hidden it takes no width, so characters sit evenly. */
    .sb-py { font: 400 .45em/1.18 var(--pinyin); letter-spacing: 0; white-space: nowrap; padding: 0 0 .14em; min-height: 1.32em; width: 0; overflow: hidden; visibility: hidden; }

    /* Off-list words: always red, always with pinyin. */
    .sb-word.is-red { color: #cc0000; }
    /* Full pinyin and word study also show black pinyin over known words. */
    .sb-word.is-red .sb-py, .sb-mode-full .sb-py, .sb-mode-study .sb-py, .sb-pyon .sb-py { visibility: visible; width: auto; overflow: visible; padding: 0 .085em .14em; }
    /* Word study: a visible boundary under each word. */
    .sb-mode-study .sb-word { border-bottom: 1px dotted #91a099; border-radius: 0; margin-right: .14em; }
    .sb-mode-study .sb-word.is-red { border-bottom-color: #cc0000; }
    .sb-word.is-selected .sb-glyph { background: #e0f3ea; }
    .sb-word.is-selected::after { content: ''; position: absolute; height: 2px; background: #007358; bottom: -2px; left: 1px; right: 1px; }

    /* ───────────── one column (tablets and phones) ───────────── */
    @media (max-width: 940px) {
        .sb-columns { display: block; }
        .sb-profile { display: none; }
        .sb-level { display: flex; align-items: center; justify-content: space-between; gap: 12px; font-size: 15px; margin: 14px 0 0; color: #49605a; }
        .sb-readcols { display: flex; flex-direction: column; align-items: stretch; }
        .sb-aside { display: contents; }
        .sb-reading { order: 1; } .sb-lookup { order: 2; } .sb-trans { order: 3; } .sb-nextbar { order: 4; } .sb-vocab { order: 5; } .sb-aside .sb-footnote { order: 6; }
        .sb-aside .sb-box, .sb-aside .sb-footnote { margin-top: 20px; }
        .sb-nextbar { margin-top: 20px; }
    }

    /* ───────────── phones ───────────── */
    @media (max-width: 600px) {
        .sb-wrap { padding: 23px 19px 48px; }
        .sb-eyebrow { font-size: 11px; letter-spacing: 1.4px; gap: 7px; }
        .sb-eyebrow::before { width: 21px; }
        .sb-h1 { font-size: 32px; letter-spacing: -.037em; margin-top: 8px; }
        .sb-lead { display: none; }
        .sb-level { font-size: 14px; margin: 13px 0 0; }
        .sb-level .sb-link { font-size: 14px; }
        .sb-columns { margin-top: 26px; }
        .sb-label { font-size: 16px; gap: 7px; }
        .sb-label .sb-muted { font-size: 13px; }
        .sb-field .sb-link { font-size: 13px; }
        .sb .sb-textarea { font-size: 16px; line-height: 1.39; height: 118px; padding: 12px 14px 30px; margin-top: 10px; }
        .sb-textarea-wrap { margin-top: 10px; }
        .sb-counter { font-size: 12px; bottom: 10px; right: 12px; }
        .sb-field + .sb-field { margin-top: 23px; }
        .sb-options { gap: 8px; margin-top: 10px; }
        .sb-choice { display: block; padding: 13px 12px; min-height: 107px; }
        .sb-choice.is-active { padding: 12.5px 11.5px; }
        .sb-choice strong { font-size: 15px; padding-right: 24px; }
        .sb-choice .sb-radio { position: absolute; top: 13px; right: 11px; width: 15px; height: 15px; margin: 0; }
        .sb-choice.is-active .sb-radio { border-width: 4.5px; top: 12.5px; right: 10.5px; }
        .sb-choice .sb-small { font-size: 13px; line-height: 1.5; margin-top: 10px; }
        .sb-choice .sb-small span { display: block; }
        .sb-choice .sb-dot { display: none !important; }
        .sb-slot { padding: 8px; gap: 7px; min-height: 50px; margin-top: 9px; }
        .sb-chip { font-size: 15px; gap: 7px; padding: 4px 9px; }
        .sb-help, .sb-fielderr { font-size: 13px; margin-top: 8px; }
        .sb-generate { margin-top: 21px; font-size: 16px; height: 51px; }
        .sb-form .sb-footnote { font-size: 13px; margin-top: 13px; }

        .sb-rhead { align-items: center; gap: 10px; }
        .sb-rhead .sb-eyebrow { display: none; }
        .sb-rtitle { font-size: 28px; gap: 2px 11px; margin-top: 0; }
        .sb-rtitle-zh { font-size: 19px; border: 0; padding-left: 0; }
        .sb-hactions { margin: 0; gap: 8px; }
        .sb-hactions .sb-btn { height: 40px; padding: 0 11px; font-size: 14px; gap: 6px; border-color: transparent; background: transparent; color: var(--teal); }
        .sb-hactions .sb-btn-primary { color: var(--teal); }
        .sb-lbl-long { display: none; }
        .sb-lbl-short { display: inline; }
        .sb-toolbar { display: block; border: 0; margin: 0; padding: 0; }
        .sb-ctl { justify-content: space-between; font-size: 14px; margin: 14px 0 12px; }
        .sb .sb-chapsel { font-size: 14px; }
        .sb-steps i { width: 26px; }
        .sb-modes { padding: 3px; }
        .sb-mode { flex: 1 0 auto; font-size: 13px; padding: 0 10px; height: 35px; }
        .sb-readcols { margin-top: 0; }
        .sb-chapter { margin: 16px 0 5px; gap: 2px 12px; }
        .sb-chapter-zh { font-size: 23px; }
        .sb-chapter-en { font-size: 16px; }
        .sb-passage { font-size: 20px; }
        .sb-passage .sb-cell { min-width: 1.03em; }
        .sb-passage .sb-plain { font-feature-settings: 'halt' 1; }
        .sb-mode-study .sb-passage { font-size: 19px; }
        .sb-aside .sb-box { margin-top: 19px; border-radius: 12px; padding: 13px 15px; }
        .sb-lookup { display: flex; flex-direction: row-reverse; align-items: center; justify-content: space-between; gap: 10px; }
        .sb-lookup .sb-kicker { display: none; }
        .sb-lookup .sb-term { margin-top: 0; gap: 2px 12px; }
        .sb-lookup-body p { margin-top: 0; font-size: 14px; }
        .sb-lookup-body .sb-hint { display: none; }
        .sb-term-zh { font-size: 22px; }
        .sb-meaning { font-size: 16px; }
        .sb-nextbar { margin-top: 18px; border: 0; padding: 0; }
        .sb-nextbar .sb-btn { font-size: 14px; padding: 0 14px; height: 44px; gap: 7px; }
        .sb-back span { display: none; }
        .sb-vocab .sb-kicker { font-size: 11px; letter-spacing: 1px; }
        .sb-note .sb-term-zh { font-size: 22px; }
        .sb-note-ex { font-size: 18px; }
        .sb-translation { font-size: 16px; margin-top: 14px; }
        .sb-aside .sb-footnote { font-size: 12px; justify-content: center; text-align: center; }
        .sb-aside .sb-footnote .sb-ico { display: none; }
    }

    /* ───────────── print sheets ─────────────
       Built only while printing, from every chapter, whatever is on screen.
       On screen they sit off-canvas at true paper size so they can be
       measured and shrunk to fit before the print dialog opens. */
    @page { size: letter; margin: 0; }
    .sb-print { position: absolute; left: -10000px; top: 0; width: 8.5in; visibility: hidden; background: #fff; color: #000; font-family: var(--sans); letter-spacing: 0; }
    .sb-print * { box-sizing: border-box; }
    .sb-sheet {
        --sheet-han: 23pt; --sheet-gap: 18px; --sheet-en: 14pt; --sheet-tight: 1;
        width: 8.5in; height: 11in; padding: .52in .61in; position: relative; overflow: hidden; background: #fff;
        break-after: page; page-break-after: always;
    }
    .sb-sheet:last-child { break-after: auto; page-break-after: auto; }
    .sb-sheet-full { --sheet-han: 20pt; --sheet-gap: 15px; }
    .sb-sheet-head, .sb-sheet-foot { display: flex; justify-content: space-between; font: 700 11px/1 var(--sans); letter-spacing: 2px; text-transform: uppercase; color: #000; }
    .sb-sheet-head { padding-bottom: 12px; border-bottom: 1px solid #000; }
    .sb-sheet-foot { position: absolute; bottom: .39in; left: .61in; right: .61in; border-top: 1px solid #000; padding-top: 9px; }
    .sb-sheet-body { display: flow-root; }
    .sb-sheet-title { font: 700 28pt/1.3 var(--serif); margin: calc(18px * var(--sheet-tight)) 0 calc(17px * var(--sheet-tight)); color: #000; display: flex; align-items: flex-end; flex-wrap: wrap; gap: 0 14px; }
    .sb-sheet-title .sb-zh { font-size: 25px; font-weight: 400; padding-bottom: .2em; }
    .sb-sheet-chapter { font-size: 19pt; font-weight: 400; margin: 0 0 calc(22px * var(--sheet-tight)); }
    .sb-sheet .sb-zh { color: #000; }
    .sb-sheet-notes { display: grid; grid-template-columns: 1fr 1fr; gap: 18px; margin: calc(12px * var(--sheet-tight)) 0 calc(24px * var(--sheet-tight)); padding: 10px 0 15px; border-top: 1px solid #999; border-bottom: 1px solid #999; }
    .sb-sheet-notes .sb-sheet-term { display: flex; align-items: flex-end; gap: 8px; font-size: 16pt; }
    .sb-sheet-notes .sb-sheet-gloss { font: 400 15px/1.3 var(--sans); padding-bottom: .5em; }
    .sb-sheet-notes .sb-sheet-ex { font-size: 14pt; margin-top: 4px; }
    .sb-sheet-reading { font-size: var(--sheet-han); margin-top: 16px; }
    .sb-sheet-reading .sb-line { margin: 0 0 var(--sheet-gap); }
    .sb-sheet-en { font: 400 var(--sheet-en)/1.42 var(--serif); color: #000; margin-top: 18px; padding-top: 12px; border-top: 1px solid #999; }
    .sb-sheet-en p { margin: 0; }

    @media print {
        html, body { background: #fff !important; margin: 0 !important; padding: 0 !important; }
        body > *:not(.sb-print) { display: none !important; }
        .sb-print { position: static; left: auto; width: auto; visibility: visible; }
        .sb-print, .sb-print * { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
    }
</style>
