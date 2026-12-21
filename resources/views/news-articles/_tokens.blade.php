<?php foreach ($units as $unit): ?>{{--

    Renders one sequence of article tokens (a title, a line, an example).

    $units  no-break units from TokenLayout::units()
    $live   true  = each word is a button that opens the definition panel
            false = plain text (shelf cards, print sheets)

    A unit is one word with the punctuation that belongs to it; lines only
    wrap between units. Each character carries its own syllable in <rt>,
    always present and shown or hidden by CSS (see _styles).

    Every piece of article text goes through Blade's escaped echo. No raw
    HTML comes from an article.

    The loops and conditions are plain PHP tags rather than @directives,
    and the comment markers only join lines: this partial must not put a
    single stray space between Chinese words, and Blade does not compile
    a directive that directly follows another one (@endif@endforeach).

--}}<span class="na-unit">{{--
    --}}<?php foreach ($unit as $part): ?>{{--
        --}}<?php if ($part['kind'] === 'word'): ?>{{--
            --}}<span class="na-word"<?php if ($live): ?> data-na-word tabindex="0" role="button" data-text="{{ $part['text'] }}" data-py="{{ $part['py'] }}" data-gloss="{{ $part['gloss'] }}"<?php endif; ?>>{{--
                --}}<?php foreach ($part['cells'] as $cell): ?><ruby>{{ $cell[0] }}<rt>{{ $cell[1] }}</rt></ruby><?php endforeach; ?>{{--
            --}}</span>{{--
        --}}<?php elseif ($part['kind'] === 'punct'): ?>{{--
            --}}<span class="na-pun">{{ $part['text'] }}</span>{{--
        --}}<?php else: ?>{{--
            --}}{{ $part['text'] }}{{--
        --}}<?php endif; ?>{{--
    --}}<?php endforeach; ?>{{--
--}}</span>{{--
--}}<?php endforeach; ?>
