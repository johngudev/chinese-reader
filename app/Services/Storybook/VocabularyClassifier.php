<?php

namespace App\Services\Storybook;

use Normalizer;

/**
 * Marks every Chinese word in a story as inside or outside the learner's
 * HSK list.
 *
 * The rule is one exact lookup per word token:
 *
 *     $token['red'] = ! isset($wordSet[$token['text']]);
 *
 * The whole token is matched as it stands. Words are never split or joined
 * to change the answer, and the same word gets the same answer everywhere
 * it appears (titles, body, examples). The model never supplies this flag.
 */
final class VocabularyClassifier
{
    /**
     * @param  array<string, mixed>  $story  Decoded story object from the model.
     * @param  array<string, true>  $wordSet  The learner's eligible HSK spellings.
     * @return array<string, mixed> The same story with `red` on every word token
     *                              and on every vocabulary note.
     */
    public function annotate(array $story, array $wordSet): array
    {
        $story['title'] = $this->tokens($story['title'] ?? [], $wordSet);

        $chapters = [];
        foreach ((array) ($story['chapters'] ?? []) as $chapter) {
            if (! is_array($chapter)) {
                continue;
            }

            $chapter['title'] = $this->tokens($chapter['title'] ?? [], $wordSet);

            $lines = [];
            foreach ((array) ($chapter['lines'] ?? []) as $line) {
                $lines[] = $this->tokens($line, $wordSet);
            }
            $chapter['lines'] = $lines;

            $notes = [];
            foreach ((array) ($chapter['focus'] ?? []) as $note) {
                if (! is_array($note)) {
                    continue;
                }

                $note['term']    = $this->nfc((string) ($note['term'] ?? ''));
                $note['red']     = ! isset($wordSet[$note['term']]);
                $note['example'] = $this->tokens($note['example'] ?? [], $wordSet);
                $notes[]         = $note;
            }
            $chapter['focus'] = $notes;

            $chapters[] = $chapter;
        }
        $story['chapters'] = $chapters;

        return $story;
    }

    /**
     * Two numbers per chapter for the log: Han characters in the body and
     * distinct red words in the body. Numbers only -- no text.
     *
     * @param  array<string, mixed>  $story  An annotated story.
     * @return list<array{han: int, red: int}>
     */
    public function chapterCounts(array $story): array
    {
        $counts = [];

        foreach ((array) ($story['chapters'] ?? []) as $chapter) {
            $han = 0;
            $red = [];

            foreach ((array) ($chapter['lines'] ?? []) as $line) {
                foreach ((array) $line as $token) {
                    if (($token['kind'] ?? null) !== 'word') {
                        continue;
                    }

                    $han += (int) preg_match_all('/\p{Han}/u', (string) ($token['text'] ?? ''));

                    if (! empty($token['red'])) {
                        $red[(string) $token['text']] = true;
                    }
                }
            }

            $counts[] = ['han' => $han, 'red' => count($red)];
        }

        return $counts;
    }

    /**
     * @param  mixed  $tokens
     * @param  array<string, true>  $wordSet
     * @return list<array<string, mixed>>
     */
    private function tokens($tokens, array $wordSet): array
    {
        $out = [];

        foreach ((array) $tokens as $token) {
            if (! is_array($token)) {
                continue;
            }

            // Structured output can return enum values with different
            // capitalisation, so compare kinds case-insensitively.
            $kind = strtolower((string) ($token['kind'] ?? ''));
            $text = $this->nfc((string) ($token['text'] ?? ''));

            $token['kind']  = $kind;
            $token['text']  = $text;
            $token['py']    = array_values(array_map(fn ($s) => $this->nfc((string) $s), (array) ($token['py'] ?? [])));
            $token['gloss'] = (string) ($token['gloss'] ?? '');

            if ($kind === 'word') {
                $token['red'] = ! isset($wordSet[$text]);
            }

            $out[] = $token;
        }

        return $out;
    }

    private function nfc(string $value): string
    {
        $normalised = Normalizer::normalize($value, Normalizer::FORM_C);

        return is_string($normalised) ? $normalised : $value;
    }
}
