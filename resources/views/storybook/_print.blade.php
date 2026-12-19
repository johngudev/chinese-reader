{{--
    Print sheets. Two US Letter sheets per chapter:
      odd  = Reading: notes, then the passage with pinyin only on off-list words
      even = Study:   the passage with full pinyin, then the English translation

    Built in the browser from the story already in memory, only while
    printing, from EVERY chapter -- whatever chapter, mode or translation
    state is on screen. No request is made and no PDF exists on the server.

    Moved to <body> (x-teleport) so the print stylesheet can hide everything
    else with one rule.
--}}
<template x-teleport="body">
    <div class="sb-print" aria-hidden="true">
        <template x-if="printing && story">
            <div>
                <template x-for="sheet in sheets" :key="sheet.key">
                    <section class="sb-sheet" :class="sheet.full ? 'sb-sheet-full sb-mode-full' : 'sb-sheet-read sb-mode-read'" :data-chapter="sheet.index + 1">
                        <header class="sb-sheet-head">
                            <span x-text="sheet.full ? 'Storybook / Pinyin' : 'Storybook / Reading'"></span>
                            <span x-text="'Chapter ' + String(sheet.index + 1).padStart(2, '0')"></span>
                        </header>

                        <div class="sb-sheet-body">
                            <h1 class="sb-sheet-title">
                                <span x-text="story.english_title"></span>
                                <span class="sb-zh" lang="zh-Hans"><span class="sb-line">@include('storybook._tokens', ['seq' => 'story.titleUnits', 'live' => false])</span></span>
                            </h1>
                            <h2 class="sb-sheet-chapter sb-zh" lang="zh-Hans">
                                <span class="sb-line">@include('storybook._tokens', ['seq' => 'sheet.chapter.titleUnits', 'live' => false])</span>
                            </h2>

                            {{-- Reading sheet only: up to two vocabulary notes above the passage. --}}
                            <template x-if="!sheet.full && sheet.chapter.notes.length">
                                <div class="sb-sheet-notes">
                                    <template x-for="(note, ni) in sheet.chapter.notes.slice(0, 2)" :key="ni">
                                        <div>
                                            <div class="sb-sheet-term">
                                                <span class="sb-zh sb-pyon" lang="zh-Hans"><span class="sb-line">@include('storybook._tokens', ['seq' => 'note.termUnits', 'live' => false])</span></span>
                                                <span class="sb-sheet-gloss" x-text="note.gloss"></span>
                                            </div>
                                            <div class="sb-zh sb-sheet-ex" lang="zh-Hans"><span class="sb-line">@include('storybook._tokens', ['seq' => 'note.exampleUnits', 'live' => false])</span></div>
                                        </div>
                                    </template>
                                </div>
                            </template>

                            <div class="sb-sheet-reading sb-zh" lang="zh-Hans">
                                <template x-for="(line, li) in sheet.chapter.lineUnits" :key="li">
                                    <div class="sb-line">@include('storybook._tokens', ['seq' => 'line', 'live' => false])</div>
                                </template>
                            </div>

                            {{-- Study sheet only: the English translation under the passage. --}}
                            <template x-if="sheet.full">
                                <div class="sb-sheet-en">
                                    <template x-for="(paragraph, pi) in sheet.chapter.paragraphs" :key="pi">
                                        <p x-text="paragraph"></p>
                                    </template>
                                </div>
                            </template>
                        </div>

                        <footer class="sb-sheet-foot">
                            <span>Let’s Read Chinese</span>
                            <span x-text="sheet.number + ' / ' + sheets.length"></span>
                        </footer>
                    </section>
                </template>
            </div>
        </template>
    </div>
</template>
