<?php

namespace App\Services\Storybook;

/**
 * One learner's vocabulary for one request: the characters they saved and
 * the HSK words those characters make eligible. Built by ProfileBuilder,
 * kept in memory only.
 */
final class Profile
{
    /** @var list<string> */
    public array $characters;

    /** @var array<string, true> Exact HSK spellings the learner can read. Check with has(). */
    public array $wordSet;

    /**
     * @param  list<string>  $characters
     * @param  array<string, true>  $wordSet
     */
    public function __construct(array $characters, array $wordSet)
    {
        $this->characters = $characters;
        $this->wordSet    = $wordSet;
    }

    public function characterCount(): int
    {
        return count($this->characters);
    }

    public function wordCount(): int
    {
        return count($this->wordSet);
    }

    public function isEmpty(): bool
    {
        return $this->wordSet === [];
    }

    /** Exact, whole-word membership. Never splits or joins words. */
    public function has(string $word): bool
    {
        return isset($this->wordSet[$word]);
    }

    /**
     * The eligible words as a sorted list (UTF-8 byte order), which is the
     * "baseline" sent to the model.
     *
     * @return list<string>
     */
    public function words(): array
    {
        $words = array_map('strval', array_keys($this->wordSet));
        sort($words, SORT_STRING);

        return $words;
    }
}
