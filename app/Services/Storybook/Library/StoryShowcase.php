<?php

namespace App\Services\Storybook\Library;

/**
 * What the home page shows of the library: one featured story with its
 * opening lines and a word looked up, then the newest other stories.
 *
 * Read from the story folder on every request, like the shelf itself, so
 * a new story is on the home page as soon as its file arrives.
 */
final class StoryShowcase
{
    /** Opening lines are added until the sample would pass this many characters. */
    private const SAMPLE_CHARACTERS = 42;

    private const SAMPLE_LINES = 3;

    private StoryLibrary $library;

    private StoryPresenter $presenter;

    public function __construct(StoryLibrary $library, StoryPresenter $presenter)
    {
        $this->library   = $library;
        $this->presenter = $presenter;
    }

    /**
     * Null when the library is switched off, cannot be read or is empty:
     * the home page then leaves the stories out.
     *
     * @return array{featured: array<string, mixed>, stories: array<int, array<string, mixed>>, totals: array{stories: int, chapters: int}}|null
     */
    public function forHome(int $limit = 6): ?array
    {
        if (! config('story-library.enabled')) {
            return null;
        }

        try {
            $entries = $this->library->entries();
        } catch (LibraryUnavailable $e) {
            return null;
        }

        // Newest first. The sort is stable, so stories of one date keep slug order.
        uasort($entries, fn (array $a, array $b) => strcmp($b['date'], $a['date']));

        $featured = $this->featured($entries);

        if ($featured === null) {
            return null;
        }

        $stories = [];

        foreach ($entries as $slug => $entry) {
            if ((string) $slug === $featured['slug']) {
                continue;
            }

            if (count($stories) === $limit) {
                break;
            }

            $stories[] = $this->card((string) $slug, $entry);
        }

        return [
            'featured' => $featured,
            'stories'  => $stories,
            'totals'   => [
                'stories'  => count($entries),
                'chapters' => array_sum(array_column($entries, 'count')),
            ],
        ];
    }

    /**
     * The story named in config when it is on the shelf, else the newest.
     *
     * @param  array<string, array<string, mixed>>  $entries  Newest first.
     * @return array<string, mixed>|null
     */
    private function featured(array $entries): ?array
    {
        $slugs  = array_map('strval', array_keys($entries));
        $chosen = (string) config('story-library.featured', '');

        if ($chosen !== '' && isset($entries[$chosen])) {
            $slugs = array_values(array_unique(array_merge([$chosen], $slugs)));
        }

        // A file can change between the shelf read and this one; try the next story then.
        foreach (array_slice($slugs, 0, 3) as $slug) {
            $story = $this->library->story($slug);

            if ($story !== null) {
                return $this->card($slug, $entries[$slug]) + $this->sample($story['chapters'][0]);
            }
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $entry  A shelf entry from StoryLibrary::entries().
     * @return array<string, mixed>
     */
    private function card(string $slug, array $entry): array
    {
        return $this->presenter->card($slug, $entry, []) + [
            'title' => implode('', array_column($entry['title'], 'text')),
        ];
    }

    /**
     * A chapter's opening lines as plain text, split around one word that
     * the page shows looked up: the first word of two or more characters.
     *
     * @param  array<string, mixed>  $chapter
     * @return array{before: string, word: array{text: string, pinyin: string, meaning: string}|null, after: string}
     */
    private function sample(array $chapter): array
    {
        $tokens = [];
        $length = 0;

        foreach (array_slice($chapter['lines'], 0, self::SAMPLE_LINES) as $line) {
            $size = mb_strlen(implode('', array_column($line, 'text')), 'UTF-8');

            if ($tokens !== [] && $length + $size > self::SAMPLE_CHARACTERS) {
                break;
            }

            $tokens = array_merge($tokens, $line);
            $length += $size;
        }

        $pick = null;

        foreach ($tokens as $index => $token) {
            if ($token['kind'] !== 'word' || ($token['gloss'] ?? '') === '') {
                continue;
            }

            if (mb_strlen($token['text'], 'UTF-8') >= 2) {
                $pick = $index;
                break;
            }

            // A single character will do when the lines hold no longer word.
            $pick = $pick ?? $index;
        }

        $text = fn (array $part) => implode('', array_column($part, 'text'));

        if ($pick === null) {
            return ['before' => $text($tokens), 'word' => null, 'after' => ''];
        }

        return [
            'before' => $text(array_slice($tokens, 0, $pick)),
            'word'   => [
                'text'    => $tokens[$pick]['text'],
                'pinyin'  => implode(' ', $tokens[$pick]['py'] ?? []),
                'meaning' => $tokens[$pick]['gloss'],
            ],
            'after'  => $text(array_slice($tokens, $pick + 1)),
        ];
    }
}
