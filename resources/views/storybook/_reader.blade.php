{{--
    The reader. Exists only while a story is in memory (x-if), and shows one
    chapter at a time. Switching chapter, mode or translation makes no
    request: everything is already in the page.
--}}
<template x-if="story">
    <section class="sb-wrap sb-reader" x-show="view === 'reader'" :class="'sb-mode-' + mode">

        <header class="sb-rhead">
            <div>
                <div class="sb-eyebrow">Storybook</div>
                <h1 class="sb-rtitle">
                    <span x-text="story.english_title"></span>
                    <span class="sb-zh sb-rtitle-zh" lang="zh-Hans">
                        <span class="sb-line">@include('storybook._tokens', ['seq' => 'story.titleUnits', 'live' => true, 'key' => "'bt'"])</span>
                    </span>
                </h1>
            </div>
            <div class="sb-hactions">
                <button type="button" class="sb-btn" @click="newStory()">
                    @include('storybook._icon', ['name' => 'plus'])<span class="sb-lbl-long">New story</span><span class="sb-lbl-short">New</span>
                </button>
                <button type="button" class="sb-btn sb-btn-primary" @click="print()" :disabled="printing" aria-label="Print or save as PDF">
                    @include('storybook._icon', ['name' => 'printer'])<span class="sb-lbl-long">Print / Save PDF</span>
                </button>
            </div>
        </header>

        <template x-if="printError">
            <div class="sb-alert" role="alert" x-text="printError"></div>
        </template>

        <div class="sb-toolbar">
            <div class="sb-ctl">
                <label>
                    <span class="sb-sr">Chapter</span>
                    <select class="sb-chapsel" @change="go(Number($event.target.value))">
                        <template x-for="(c, i) in story.chapters" :key="i">
                            <option :value="i" :selected="i === chapter" x-text="'Chapter ' + (i + 1) + ' of ' + story.chapters.length"></option>
                        </template>
                    </select>
                </label>
                <div class="sb-steps" aria-hidden="true">
                    <template x-for="(c, i) in story.chapters" :key="i"><i :class="{ 'is-on': i <= chapter }"></i></template>
                </div>
            </div>
            <div class="sb-modes" role="group" aria-label="Reading mode">
                <button type="button" class="sb-mode" :class="{ 'is-on': mode === 'read' }" :aria-pressed="mode === 'read' ? 'true' : 'false'" @click="mode = 'read'">Read</button>
                <button type="button" class="sb-mode" :class="{ 'is-on': mode === 'full' }" :aria-pressed="mode === 'full' ? 'true' : 'false'" @click="mode = 'full'">Full pinyin</button>
                <button type="button" class="sb-mode" :class="{ 'is-on': mode === 'study' }" :aria-pressed="mode === 'study' ? 'true' : 'false'" @click="mode = 'study'">Word study</button>
            </div>
        </div>

        <div class="sb-readcols">

            {{-- The chapter --}}
            <div class="sb-reading">
                <div class="sb-chapter">
                    <span class="sb-zh sb-chapter-zh" lang="zh-Hans">
                        <span class="sb-line">@include('storybook._tokens', ['seq' => 'current.titleUnits', 'live' => true, 'key' => "'ct' + chapter + '-'"])</span>
                    </span>
                    <span class="sb-chapter-en" x-text="current.english_title"></span>
                </div>

                <div class="sb-passage sb-zh" lang="zh-Hans">
                    <template x-for="(line, li) in current.lineUnits" :key="'l' + chapter + '-' + li">
                        <div class="sb-line">@include('storybook._tokens', ['seq' => 'line', 'live' => true])</div>
                    </template>
                </div>

                <button type="button" class="sb-link sb-copy" @click="copyText()">
                    @include('storybook._icon', ['name' => 'copy'])<span x-text="copied ? 'Copied' : 'Copy Chinese text'"></span>
                </button>
            </div>

            <aside class="sb-aside">

                {{-- English translation (replaces the side panels while shown) --}}
                <template x-if="showTranslation">
                    <div class="sb-box sb-trans">
                        <div class="sb-between">
                            <div class="sb-kicker">@include('storybook._icon', ['name' => 'translate'])English translation</div>
                            <button type="button" class="sb-close" @click="showTranslation = false" aria-label="Hide translation">@include('storybook._icon', ['name' => 'x'])</button>
                        </div>
                        <div class="sb-translation">
                            <template x-for="(paragraph, pi) in current.paragraphs" :key="'p' + chapter + '-' + pi">
                                <p x-text="paragraph"></p>
                            </template>
                        </div>
                    </div>
                </template>

                {{-- Word lookup: announced to screen readers when it changes --}}
                <div class="sb-box sb-lookup" x-show="!showTranslation || selected" role="status" aria-live="polite">
                    <div class="sb-between">
                        <div class="sb-kicker">@include('storybook._icon', ['name' => 'search'])Word lookup</div>
                        <button type="button" class="sb-close" x-show="selected" @click="clearSelection()" aria-label="Close word lookup">@include('storybook._icon', ['name' => 'x'])</button>
                    </div>
                    <div class="sb-lookup-body">
                        <template x-if="selected">
                            <div>
                                <div class="sb-term">
                                    <span class="sb-zh sb-term-zh sb-pyon" lang="zh-Hans">
                                        <span class="sb-word" :class="{ 'is-red': selected.red }">
                                            <template x-for="(cell, ci) in selectedCells" :key="selectedPath + '-' + ci">
                                                <span class="sb-cell"><span class="sb-py" x-text="cell.py"></span><span class="sb-glyph" x-text="cell.ch"></span></span>
                                            </template>
                                        </span>
                                    </span>
                                    <span class="sb-meaning" x-text="selected.gloss"></span>
                                </div>
                                <p class="sb-small sb-muted" x-show="selected.red">Outside your HSK list.</p>
                                <p class="sb-small sb-muted sb-hint">Select another word to look it up.</p>
                            </div>
                        </template>
                        <template x-if="!selected">
                            <p class="sb-small sb-muted">Select any word to see its pinyin and meaning.</p>
                        </template>
                    </div>
                </div>

                {{-- Vocabulary notes for this chapter --}}
                <template x-if="!showTranslation && current.notes.length">
                    <div class="sb-box sb-vocab">
                        <div class="sb-kicker">@include('storybook._icon', ['name' => 'book'])New words</div>
                        <template x-for="(note, ni) in current.notes" :key="'n' + chapter + '-' + ni">
                            <div>
                                <hr class="sb-sep" x-show="ni > 0">
                                <div class="sb-note">
                                    <div class="sb-term">
                                        <span class="sb-zh sb-term-zh sb-pyon" lang="zh-Hans">
                                            <span class="sb-line">@include('storybook._tokens', ['seq' => 'note.termUnits', 'live' => true])</span>
                                        </span>
                                        <span class="sb-meaning" x-text="note.gloss"></span>
                                    </div>
                                    <div class="sb-zh sb-note-ex" lang="zh-Hans">
                                        <span class="sb-line">@include('storybook._tokens', ['seq' => 'note.exampleUnits', 'live' => true])</span>
                                    </div>
                                </div>
                            </div>
                        </template>
                    </div>
                </template>

                <div class="sb-footnote">
                    @include('storybook._icon', ['name' => 'info'])
                    <span>This story is only in this tab. Print or save a PDF before you leave.</span>
                </div>
            </aside>

            {{-- Previous · Translation · Next --}}
            <div class="sb-nextbar">
                <button type="button" class="sb-back" @click="go(chapter - 1)" :disabled="chapter === 0" aria-label="Previous chapter">
                    @include('storybook._icon', ['name' => 'arrow-left'])<span>Previous</span>
                </button>
                <button type="button" class="sb-btn" :class="{ 'is-on': showTranslation }" @click="showTranslation = !showTranslation" :aria-expanded="showTranslation ? 'true' : 'false'">
                    @include('storybook._icon', ['name' => 'translate'])
                    <span class="sb-lbl-long" x-text="showTranslation ? 'Hide translation' : 'Show translation'"></span><span class="sb-lbl-short">Translation</span>
                </button>
                <button type="button" class="sb-btn sb-btn-primary" @click="go(chapter + 1)" :disabled="chapter >= story.chapters.length - 1">
                    <span class="sb-lbl-long">Next chapter</span><span class="sb-lbl-short">Next</span>@include('storybook._icon', ['name' => 'arrow-right'])
                </button>
            </div>
        </div>
    </section>
</template>
