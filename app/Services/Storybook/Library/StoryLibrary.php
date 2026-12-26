<?php

namespace App\Services\Storybook\Library;

use Illuminate\Contracts\Cache\Repository as Cache;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * The live library: whatever valid story.json files are in the configured
 * folder right now.
 *
 * Nothing is published, imported or indexed. Every request looks at the
 * folder again:
 *
 *   - the shelf lists the folder and re-reads only stories whose file has
 *     changed since last time (a small cache remembers the rest);
 *   - opening a book reads that one story.json directly, so a story is
 *     readable at its own address before anyone has visited the shelf;
 *   - pictures are checked on their own, each time they are shown or
 *     served, so new or replaced art appears without touching the JSON.
 *
 * One bad story never takes the others down: it is left out, and the
 * reason is logged under its slug. Emptying the cache changes nothing a
 * reader can see.
 */
final class StoryLibrary
{
    /** Bump when the shape of a cached shelf entry changes. */
    private const PARSER_VERSION = 4;

    /** A file changed this recently is re-read even if it looks the same. */
    private const RACY_SECONDS = 2;

    private StoryValidator $validator;

    private Cache $cache;

    private string $path;

    public function __construct(StoryValidator $validator, Cache $cache, ?string $path = null)
    {
        $this->validator = $validator;
        $this->cache     = $cache;
        $this->path      = rtrim($path ?? (string) config('story-library.path'), '/\\');
    }

    // ───────────────────────── the shelf ─────────────────────────

    /**
     * One shelf entry per valid story, keyed by slug, in slug order:
     * english_title, title (tokens), date, teaser, hsk_level (or null),
     * collection, lesson_number, count, cover, search.
     *
     * @return array<string, array<string, mixed>>
     *
     * @throws LibraryUnavailable when the folder itself cannot be listed.
     */
    public function entries(): array
    {
        if (! is_dir($this->path)) {
            throw new LibraryUnavailable('The story folder does not exist: '.$this->path);
        }

        $names = @scandir($this->path);

        if ($names === false) {
            throw new LibraryUnavailable('The story folder could not be read: '.$this->path);
        }

        sort($names, SORT_STRING);

        $known   = $this->remembered();
        $records = [];
        $changed = false;

        foreach ($names as $name) {
            if (! StoryValidator::isValidSlug($name)) {
                continue;   // ., .., .DS_Store, stray files, folders that are not slugs
            }

            $file = $this->storyFile($name);

            if ($file === null) {
                continue;   // art without a story.json is not a story
            }

            $identity = $this->identity($file);
            $previous = $known[$name] ?? null;

            if (is_array($previous) && ($previous['id'] ?? null) === $identity && ! $this->isRacy($file)) {
                $records[$name] = $previous;

                continue;
            }

            $raw = @file_get_contents($file);

            if ($raw === false) {
                continue;   // unreadable right now: leave it out, remember nothing, look again next time
            }

            $hash = sha1($raw);

            if (is_array($previous) && ($previous['sha'] ?? null) === $hash) {
                // Touched but not edited: keep what we worked out before.
                $records[$name] = ['id' => $identity, 'sha' => $hash, 'entry' => $previous['entry'] ?? null];
                $changed        = $changed || ($previous['id'] ?? null) !== $identity;

                continue;
            }

            $story          = $this->parse($name, $raw);
            $records[$name] = ['id' => $identity, 'sha' => $hash, 'entry' => $story === null ? null : $this->entry($story)];
            $changed        = true;
        }

        if ($changed || array_keys($records) !== array_keys($known)) {
            $this->remember($records);
        }

        $entries = [];
        foreach ($records as $slug => $record) {
            if (is_array($record['entry'])) {
                $entries[(string) $slug] = $record['entry'];
            }
        }

        return $entries;
    }

    // ───────────────────────── one story ─────────────────────────

    /**
     * The whole story, read fresh from its own file. Null when there is no
     * such story or its JSON does not pass the contract.
     *
     * @return array<string, mixed>|null
     */
    public function story(string $slug): ?array
    {
        if (! StoryValidator::isValidSlug($slug)) {
            return null;
        }

        $file = $this->storyFile($slug);

        if ($file === null) {
            return null;
        }

        $raw = @file_get_contents($file);

        return $raw === false ? null : $this->parse($slug, $raw);
    }

    // ───────────────────────── pictures ─────────────────────────

    /**
     * A short token that changes whenever the picture file changes, or
     * null when the picture is not there (yet). Used in picture addresses
     * so a replaced file is fetched again on the next page view.
     */
    public function imageVersion(string $slug, string $file): ?string
    {
        $path = $this->imageFile($slug, $file);

        if ($path === null) {
            return null;
        }

        return dechex((int) filemtime($path)).'-'.dechex((int) filesize($path));
    }

    /**
     * A picture that may be sent to a browser: named by the story itself,
     * a real file inside the story's own folder, and truly the kind of
     * image its extension says. Null otherwise.
     *
     * @param  array<string, mixed>  $story  As returned by story().
     * @return array{path: string, mime: string, version: string}|null
     */
    public function image(string $slug, array $story, string $file): ?array
    {
        $referenced = false;

        foreach ((array) ($story['chapters'] ?? []) as $chapter) {
            if (($chapter['image'] ?? null) === $file) {
                $referenced = true;
                break;
            }
        }

        $path = $referenced ? $this->imageFile($slug, $file) : null;

        if ($path === null) {
            return null;
        }

        $expected = StoryValidator::MIME_BY_EXTENSION[strtolower(pathinfo($file, PATHINFO_EXTENSION))] ?? null;
        $info     = @getimagesize($path);

        if ($expected === null || ! is_array($info) || ($info['mime'] ?? null) !== $expected) {
            return null;   // missing type, corrupt bytes, or a file still being uploaded
        }

        return [
            'path'    => $path,
            'mime'    => $expected,
            'version' => dechex((int) filemtime($path)).'-'.dechex((int) filesize($path)),
        ];
    }

    // ───────────────────────── files ─────────────────────────

    /** The story.json of a slug, when it is an ordinary file in an ordinary folder. */
    private function storyFile(string $slug): ?string
    {
        $directory = $this->path.DIRECTORY_SEPARATOR.$slug;
        $file      = $directory.DIRECTORY_SEPARATOR.'story.json';

        if (is_link($directory) || ! is_dir($directory) || is_link($file) || ! is_file($file)) {
            return null;
        }

        return $file;
    }

    /** A numbered picture inside a story's own folder: never a link, never outside it. */
    private function imageFile(string $slug, string $file): ?string
    {
        if (! StoryValidator::isValidSlug($slug) || preg_match(StoryValidator::IMAGE_PATTERN, $file) !== 1) {
            return null;
        }

        $directory = $this->path.DIRECTORY_SEPARATOR.$slug;
        $path      = $directory.DIRECTORY_SEPARATOR.$file;

        if (is_link($directory) || is_link($path) || ! is_file($path)) {
            return null;
        }

        $root = realpath($directory);
        $real = realpath($path);

        if ($root === false || $real === false || strpos($real, $root.DIRECTORY_SEPARATOR) !== 0) {
            return null;
        }

        return $real;
    }

    private function identity(string $file): string
    {
        clearstatcache(true, $file);
        $stat = @stat($file);

        return $stat === false ? '' : $stat['size'].'-'.$stat['mtime'].'-'.$stat['ino'];
    }

    /**
     * Timestamps have one-second steps, so a file written a moment ago
     * could change again without looking different. Re-read those.
     */
    private function isRacy(string $file): bool
    {
        return time() - (int) @filemtime($file) <= self::RACY_SECONDS;
    }

    // ───────────────────────── parsing ─────────────────────────

    /**
     * @return array<string, mixed>|null
     */
    private function parse(string $slug, string $raw): ?array
    {
        $report = $this->validator->validate($raw);

        if ($report['story'] === null) {
            $this->diagnose($slug, sha1($raw), $report['errors']);

            return null;
        }

        if ($report['warnings'] !== []) {
            $this->warn($slug, sha1($raw), $report['warnings']);
        }

        return $report['story'];
    }

    /**
     * What the shelf needs to know about a story.
     *
     * @param  array<string, mixed>  $story
     * @return array<string, mixed>
     */
    private function entry(array $story): array
    {
        $chapters = [];

        foreach ($story['chapters'] as $chapter) {
            $text = '';

            foreach ($chapter['lines'] as $line) {
                foreach ($line as $token) {
                    $text .= $token['text'];
                }
            }

            $chapters[] = $text;
        }

        return [
            'english_title' => $story['english_title'],
            'title'         => $story['title'],
            'date'          => $story['date'],
            'teaser'        => $story['teaser'],
            'hsk_level'     => $story['hsk_level'],
            'collection'    => $story['collection'],
            'lesson_number' => $story['lesson_number'],
            'count'         => count($story['chapters']),
            'cover'         => $story['chapters'][0]['image'],
            'search'        => implode(' ', $chapters),
        ];
    }

    /**
     * Say why a story was left out, under its slug. Once an hour per
     * version of the file is enough.
     *
     * @param  list<array{path: string, message: string}>  $errors
     */
    private function diagnose(string $slug, string $hash, array $errors): void
    {
        try {
            if (! $this->cache->add('story-library:skipped:'.$slug.':'.$hash, true, 3600)) {
                return;
            }
        } catch (Throwable $e) {
            // No cache: log every time rather than not at all.
        }

        Log::warning('Storybook Library: story "'.$slug.'" was skipped because its story.json is not valid.', [
            'slug'     => $slug,
            'problems' => array_map(
                fn (array $error) => ($error['path'] !== '' ? $error['path'].': ' : '').$error['message'],
                array_slice($errors, 0, 10)
            ),
            'more'     => max(0, count($errors) - 10),
        ]);
    }

    /**
     * Note a problem that did not hide the story, such as an unusable HSK
     * level. Once an hour per version of the file is enough.
     *
     * @param  list<array{path: string, message: string}>  $warnings
     */
    private function warn(string $slug, string $hash, array $warnings): void
    {
        try {
            if (! $this->cache->add('story-library:warned:'.$slug.':'.$hash, true, 3600)) {
                return;
            }
        } catch (Throwable $e) {
            // No cache: log every time rather than not at all.
        }

        Log::warning('Storybook Library: story "'.$slug.'" is shown, but part of its story.json was ignored.', [
            'slug'     => $slug,
            'problems' => array_map(fn (array $warning) => $warning['path'].': '.$warning['message'], $warnings),
        ]);
    }

    // ───────────────────────── memory ─────────────────────────

    private function memoryKey(): string
    {
        return 'story-library:shelf:v'.self::PARSER_VERSION.':'.md5($this->path);
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private function remembered(): array
    {
        try {
            $records = $this->cache->get($this->memoryKey());
        } catch (Throwable $e) {
            return [];
        }

        return is_array($records) ? $records : [];
    }

    /**
     * @param  array<string, array<string, mixed>>  $records
     */
    private function remember(array $records): void
    {
        try {
            $this->cache->put($this->memoryKey(), $records, 60 * 60 * 24 * 30);
        } catch (Throwable $e) {
            // The cache is a convenience. Without it every story is simply read again.
        }
    }
}
