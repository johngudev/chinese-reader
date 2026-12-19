{{--
    Renders one sequence of story tokens (a title, a line, an example).

    $seq   JS expression: a list of laid-out units (see layout() in _script).
    $live  true = each word is a button that opens the lookup; false = plain
           spans (print sheets, static examples).
    $key   optional JS expression used as a key prefix.

    A unit is a no-wrap group: opening punctuation + one word or name +
    closing punctuation. Lines only ever wrap BETWEEN units. Each word is a
    row of cells, one per character, with that character's pinyin above it.
    The pinyin row is always there; CSS decides whether it is visible, so
    switching reading modes never moves the text.

    All text is set with x-text (escaped). No raw HTML is injected.
--}}
<template x-for="(unit, ui) in {{ $seq }}" :key="{{ $key ?? "''" }} + ui">
    <span class="sb-unit">
        <template x-for="(part, pi) in unit.parts" :key="pi">
            <span class="sb-part">
                <template x-if="part.w">
                    @if ($live ?? false)
                        <button type="button" class="sb-word"
                                :class="{ 'is-red': part.w.red, 'is-selected': selectedPath === part.path }"
                                :aria-label="wordLabel(part.w)"
                                :aria-pressed="selectedPath === part.path ? 'true' : 'false'"
                                @click="select(part)">
                            <template x-for="(cell, ci) in part.cells" :key="ci">
                                <span class="sb-cell"><span class="sb-py" x-text="cell.py"></span><span class="sb-glyph" x-text="cell.ch"></span></span>
                            </template>
                        </button>
                    @else
                        <span class="sb-word" :class="{ 'is-red': part.w.red }">
                            <template x-for="(cell, ci) in part.cells" :key="ci">
                                <span class="sb-cell"><span class="sb-py" x-text="cell.py"></span><span class="sb-glyph" x-text="cell.ch"></span></span>
                            </template>
                        </span>
                    @endif
                </template>
                <template x-if="!part.w">
                    <span class="sb-plain" x-text="part.text"></span>
                </template>
            </span>
        </template>
    </span>
</template>
