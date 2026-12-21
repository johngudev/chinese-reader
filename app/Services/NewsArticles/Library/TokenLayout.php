<?php

namespace App\Services\NewsArticles\Library;

/**
 * Groups a token list into no-break units for display.
 *
 * A unit is one word (or name) together with the punctuation that belongs
 * to it: opening marks stay with the word AFTER them, every other mark
 * stays with the word BEFORE it. Lines only ever wrap between units, so a
 * full stop can never start a line and an opening quote can never end one.
 *
 * Token text is never changed, split or joined. Each word keeps its own
 * pinyin and gloss, one syllable per character.
 */
final class TokenLayout
{
    private const OPENING = '/\A[“‘（《〈「『【〔［｛(\[{]+\z/u';

    /**
     * @param  list<array<string, mixed>>  $tokens
     * @return list<list<array<string, mixed>>>  Units; each unit is a list of parts.
     *
     *   part = ['kind' => 'word', 'text', 'py', 'gloss', 'cells' => [[char, syllable], ...]]
     *        | ['kind' => 'punct', 'text']
     *        | ['kind' => 'text', 'text']        a name or a space
     */
    public static function units(array $tokens): array
    {
        $units = [];
        $lead  = [];   // opening punctuation waiting for the next word

        foreach ($tokens as $token) {
            $kind = (string) ($token['kind'] ?? '');
            $text = (string) ($token['text'] ?? '');

            if ($text === '') {
                continue;
            }

            if ($kind === 'punct') {
                $part = ['kind' => 'punct', 'text' => $text];

                if ($units === [] || preg_match(self::OPENING, $text) === 1) {
                    $lead[] = $part;
                } else {
                    $units[count($units) - 1][] = $part;
                }

                continue;
            }

            if ($kind === 'word') {
                $py    = array_values((array) ($token['py'] ?? []));
                $cells = [];

                foreach (mb_str_split($text, 1, 'UTF-8') as $index => $character) {
                    $cells[] = [$character, (string) ($py[$index] ?? '')];
                }

                $part = [
                    'kind'  => 'word',
                    'text'  => $text,
                    'py'    => implode(' ', $py),
                    'gloss' => (string) ($token['gloss'] ?? ''),
                    'cells' => $cells,
                ];
            } else {
                $part = ['kind' => 'text', 'text' => $text];
            }

            $lead[]  = $part;
            $units[] = $lead;
            $lead    = [];
        }

        if ($lead !== []) {
            $units[] = $lead;   // punctuation with no word after it
        }

        return $units;
    }
}
