{{-- Create a story. Shown first, and again when "New story" is pressed. --}}
<section class="sb-wrap sb-form" x-show="view === 'form'">

    <div class="sb-eyebrow">Storybook</div>
    <h1 class="sb-h1">Create a story</h1>
    <p class="sb-lead">Choose what to read about. We’ll use your Chinese vocabulary to write it.</p>

    {{-- Phones and tablets: the reading level as one line (the side panel is hidden there). --}}
    <div class="sb-level">
        <span>{{ number_format($characterCount) }} characters · {{ number_format($wordCount) }} HSK words</span>
        <a class="sb-link" href="{{ route('characters') }}">Edit @include('storybook._icon', ['name' => 'pencil'])</a>
    </div>

    <div class="sb-columns">
        <div>

            {{-- A story is already open: say what generating another one does. --}}
            <template x-if="story">
                <div class="sb-notice sb-between">
                    <span>Your current story stays open until the new one is ready. A new story replaces it.</span>
                    <button type="button" class="sb-link" @click="backToStory()">Back to story</button>
                </div>
            </template>

            @if ($wordCount === 0)
                <div class="sb-alert" role="status">
                    @if ($characterCount === 0)
                        You haven’t saved any characters yet, so there’s nothing to write a story from.
                    @else
                        None of your saved characters make an HSK word yet, so there’s nothing to write a story from.
                    @endif
                    Add the characters you know on
                    <a class="sb-link" href="{{ route('characters') }}">My characters</a>, then come back.
                </div>
            @endif

            <form @submit.prevent="generate()" novalidate>

                {{-- Story idea --}}
                <div class="sb-field">
                    <div class="sb-between">
                        <label class="sb-label" for="sb-topic">Story idea <span class="sb-muted">Optional</span></label>
                        <button type="button" class="sb-link" @click="surprise()" :disabled="busy">
                            @include('storybook._icon', ['name' => 'dice'])Surprise me
                        </button>
                    </div>
                    <div class="sb-textarea-wrap">
                        <textarea id="sb-topic" class="sb-textarea" x-model="form.topic" maxlength="{{ $topicMax }}"
                                  :disabled="busy" placeholder="Leave this empty and we’ll pick something for you."
                                  aria-describedby="sb-topic-count"></textarea>
                        <span class="sb-counter" id="sb-topic-count" x-text="form.topic.length + ' / {{ $topicMax }}'"></span>
                    </div>
                    <p class="sb-fielderr" x-show="fieldErrors.topic" x-text="fieldErrors.topic" role="alert"></p>
                </div>

                {{-- Length --}}
                <div class="sb-field" role="radiogroup" aria-labelledby="sb-length-label">
                    <div class="sb-label" id="sb-length-label">Length</div>
                    <div class="sb-options">
                        <label class="sb-choice" :class="{ 'is-active': form.chapters === 3 }">
                            <input type="radio" name="sb-length" value="3" x-model.number="form.chapters" :disabled="busy">
                            <span class="sb-radio" aria-hidden="true"></span>
                            <span>
                                <strong>Three chapters</strong>
                                <span class="sb-small sb-muted"><span>~240 characters</span><span class="sb-dot"> · </span><span>6 PDF pages</span></span>
                            </span>
                        </label>
                        <label class="sb-choice" :class="{ 'is-active': form.chapters === 1 }">
                            <input type="radio" name="sb-length" value="1" x-model.number="form.chapters" :disabled="busy">
                            <span class="sb-radio" aria-hidden="true"></span>
                            <span>
                                <strong>Short read</strong>
                                <span class="sb-small sb-muted"><span>~80 characters</span><span class="sb-dot"> · </span><span>2 PDF pages</span></span>
                            </span>
                        </label>
                    </div>
                    <p class="sb-fielderr" x-show="fieldErrors.chapters" x-text="fieldErrors.chapters" role="alert"></p>
                </div>

                {{-- Practice words --}}
                <div class="sb-field">
                    <div class="sb-between">
                        <label class="sb-label" for="sb-word">Practice words <span class="sb-muted">Optional</span></label>
                        <span class="sb-small sb-muted" x-text="form.words.length + ' / {{ $wordsMax }}'"></span>
                    </div>
                    <div class="sb-slot" @click="$refs.wordInput.focus()">
                        <template x-for="(word, wi) in form.words" :key="word">
                            <span class="sb-chip" lang="zh-Hans">
                                <span x-text="word"></span>
                                <button type="button" @click.stop="removeWord(wi)" :aria-label="'Remove ' + word" :disabled="busy">
                                    @include('storybook._icon', ['name' => 'x'])
                                </button>
                            </span>
                        </template>
                        <span class="sb-add" x-show="form.words.length < {{ $wordsMax }}">
                            @include('storybook._icon', ['name' => 'plus'])
                            <input id="sb-word" type="text" x-ref="wordInput" x-model="form.draft" lang="zh-Hans"
                                   placeholder="Add a word" autocomplete="off" autocapitalize="off" spellcheck="false"
                                   :disabled="busy" @keydown="wordKey($event)" @blur="addWord()">
                        </span>
                    </div>
                    <p class="sb-help" x-show="!fieldErrors.words">We’ll use these words where they fit the story.</p>
                    <p class="sb-fielderr" x-show="fieldErrors.words" x-text="fieldErrors.words" role="alert"></p>
                </div>

                <button type="submit" class="sb-btn sb-btn-primary sb-generate" :disabled="busy || !canGenerate" :aria-busy="busy ? 'true' : 'false'">
                    <template x-if="!busy">
                        <span class="sb-row">Generate story @include('storybook._icon', ['name' => 'arrow-right'])</span>
                    </template>
                    <template x-if="busy">
                        <span class="sb-row"><span class="sb-spin" aria-hidden="true"></span> Writing your story…</span>
                    </template>
                </button>

                <p class="sb-busy" x-show="busy" role="status">
                    This can take a few minutes. Keep this tab open.
                    <span x-text="elapsedLabel"></span>
                </p>

                {{-- Something went wrong: the reason, and an explicit retry. --}}
                <template x-if="error">
                    <div class="sb-alert sb-after" role="alert">
                        <span x-text="error.message"></span>
                        <small x-show="error.detail" x-text="error.detail"></small>
                        <template x-if="error.retry">
                            <div><button type="button" class="sb-btn" @click="generate()">Try again</button></div>
                        </template>
                    </div>
                </template>

                <div class="sb-footnote" x-show="!busy">
                    @include('storybook._icon', ['name' => 'info'])
                    <span>Your story disappears when you reload or close this tab.</span>
                </div>
            </form>
        </div>

        {{-- Desktop side panel --}}
        <aside class="sb-box sb-profile">
            <h2>Your reading level</h2>
            <div class="sb-counts">
                <div><div class="sb-bignum">{{ number_format($characterCount) }}</div><div class="sb-small sb-muted">Characters</div></div>
                <div><div class="sb-bignum">{{ number_format($wordCount) }}</div><div class="sb-small sb-muted">HSK words</div></div>
            </div>
            <a class="sb-link" href="{{ route('characters') }}">Edit my characters @include('storybook._icon', ['name' => 'arrow-right'])</a>

            <hr class="sb-sep">
            <h3>How to read the story</h3>
            {{-- A fixed illustration of the marking, not the learner's own words. --}}
            <div class="sb-example sb-zh" lang="zh-Hans" aria-hidden="true">
                {{-- One line, no whitespace between units: stray spaces would show as gaps. --}}
                <span class="sb-line">@foreach ([['你', '', false], ['想', '', false], ['听', 'tīng', true], ['个', '', false], ['故事', 'gù shi', true], ['吗', '', false]] as [$text, $pinyin, $red])<span class="sb-unit"><span class="sb-word {{ $red ? 'is-red' : '' }}">@foreach (mb_str_split($text) as $i => $ch)<span class="sb-cell"><span class="sb-py">{{ explode(' ', $pinyin)[$i] ?? '' }}</span><span class="sb-glyph">{{ $ch }}</span></span>@endforeach</span>@if ($loop->last)<span class="sb-plain">？</span>@endif</span>@endforeach</span>
            </div>
            <p class="sb-paragraph">Words outside your HSK list appear in <span class="sb-redtext">red with pinyin</span>. Select any word to see what it means.</p>

            <hr class="sb-sep">
            <div class="sb-row">@include('storybook._icon', ['name' => 'book'])<h3>New vocabulary</h3></div>
            <p class="sb-paragraph" style="margin-top:10px">Each chapter aims to introduce up to two words. They stay red when you see them again.</p>
        </aside>
    </div>
</section>
