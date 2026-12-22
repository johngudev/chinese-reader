<?php

namespace App\Services\Storybook\Library;

use Illuminate\Support\Carbon;

/**
 * Shapes shared story data for the two pages: a card on the shelf and a
 * book in the reader. Token lists become no-break display units; picture
 * names become addresses (or a placeholder when the file is not there).
 *
 * Nothing about a reader is added here.
 */
final class StoryPresenter
{
    private StoryLibrary $library;

    public function __construct(StoryLibrary $library)
    {
        $this->library = $library;
    }

    /**
     * @param  array<string, mixed>  $entry  A shelf entry from StoryLibrary::entries().
     * @param  array<string, scalar>  $query  Shelf filters to carry into the reader.
     * @return array<string, mixed>
     */
    public function card(string $slug, array $entry, array $query): array
    {
        return [
            'slug'          => $slug,
            'href'          => route('story-library.show', ['slug' => $slug] + $query),
            'english_title' => $entry['english_title'],
            'titleUnits'    => TokenLayout::units($entry['title']),
            'date'          => $this->date($entry['date']),
            'hsk_level'     => $entry['hsk_level'],
            'count'         => $entry['count'],
            'teaser'        => $entry['teaser'],
            'cover'         => $this->picture($slug, $entry['cover'], $entry['english_title']),
        ];
    }

    /**
     * @param  array<string, mixed>  $story  A whole story from StoryLibrary::story().
     * @return array<string, mixed>
     */
    public function book(string $slug, array $story): array
    {
        $chapters = [];

        foreach ($story['chapters'] as $index => $chapter) {
            $notes = [];

            foreach ($chapter['focus'] as $note) {
                // The note's own term, reading and meaning, shown as one word.
                $term = ['kind' => 'word', 'text' => $note['term'], 'py' => $note['pinyin'], 'gloss' => $note['meaning']];

                $notes[] = [
                    'termUnits'    => TokenLayout::units([$term]),
                    'meaning'      => $note['meaning'],
                    'exampleUnits' => TokenLayout::units($note['example']),
                ];
            }

            $chapters[] = [
                'number'        => $index + 1,
                'english_title' => $chapter['english_title'],
                'titleUnits'    => TokenLayout::units($chapter['title']),
                'picture'       => $this->picture($slug, $chapter['image'], $chapter['english_title']),
                'lines'         => array_map(fn (array $line) => TokenLayout::units($line), $chapter['lines']),
                'notes'         => $notes,
                'translation'   => $chapter['translation'],
            ];
        }

        return [
            'slug'          => $slug,
            'english_title' => $story['english_title'],
            'titleUnits'    => TokenLayout::units($story['title']),
            'teaser'        => $story['teaser'],
            'chapters'      => $chapters,
        ];
    }

    /**
     * The address of a picture that is on disk now, with a version token
     * so a replaced file is fetched again. No address when it is missing:
     * the page then shows a quiet placeholder carrying the same label.
     *
     * @return array{url: string|null, alt: string}
     */
    private function picture(string $slug, string $file, string $label): array
    {
        $version = $this->library->imageVersion($slug, $file);

        return [
            'url' => $version === null
                ? null
                : route('story-library.image', ['slug' => $slug, 'file' => $file, 'v' => $version]),
            'alt' => $label,
        ];
    }

    private function date(string $date): string
    {
        return Carbon::createFromFormat('!Y-m-d', $date)->format('M j, Y');
    }
}
