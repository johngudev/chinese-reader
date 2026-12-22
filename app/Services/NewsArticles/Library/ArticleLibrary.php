<?php

namespace App\Services\NewsArticles\Library;

use Illuminate\Contracts\Cache\Repository as Cache;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * The live news archive: whatever valid story.json files are in the
 * configured folder right now. (The file keeps the name story.json so
 * one authoring format serves News and the Storybook Library; the two
 * share no code.)
 *
 * Nothing is published, imported or indexed. Every request looks at the
 * folder again:
 *
 *   - the shelf lists the folder and re-reads only articles whose file has
 *     changed since last time (a small cache remembers the rest);
 *   - opening an article reads that one story.json directly, so it is
 *     readable at its own address before anyone has visited the shelf;
 *   - pictures are checked on their own, each time they are shown or
 *     served, so new or replaced art appears without touching the JSON.
 *
 * One bad article never takes the others down: it is left out, and the
 * reason is logged under its slug. Emptying the cache changes nothing a
 * reader can see.
 */
final class ArticleLibrary
{
    /** Bump when the shape of a cached shelf entry changes. */
    private const PARSER_VERSION = 3;

    /** A file changed this recently is re-read even if it looks the same. */
    private const RACY_SECONDS = 2;

    private ArticleValidator $validator;

    private Cache $cache;

    private string $path;

    public function __construct(ArticleValidator $validator, Cache $cache, ?string $path = null)
    {
        $this->validator = $validator;
        $this->cache     = $cache;
        $this->path      = rtrim($path ?? (string) config('news-articles.path'), '/\\');
    }

    // ───────────────────────── the shelf ─────────────────────────

    /**
     * One shelf entry per valid article, keyed by slug, in slug order:
     * english_title, title (tokens), date, teaser, hsk_level (or null),
     * count, cover, search.
     *
     * @return array<string, array<string, mixed>>
     *
     * @throws LibraryUnavailable when the folder itself cannot be listed.
     */
    public function entries(): array
    {
        if (! is_dir($this->path)) {
            throw new LibraryUnavailable('The article folder does not exist: '.$this->path);
        }

        $names = @scandir($this->path);

        if ($names === false) {
            throw new LibraryUnavailable('The article folder could not be read: '.$this->path);
        }

        sort($names, SORT_STRING);

        $known   = $this->remembered();
        $records = [];
        $changed = false;

        foreach ($names as $name) {
            if (! ArticleValidator::isValidSlug($name)) {
                continue;   // ., .., .DS_Store, stray files, folders that are not slugs
            }

            $file = $this->articleFile($name);

            if ($file === null) {
                continue;   // art without a story.json is not an article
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

            $article          = $this->parse($name, $raw);
            $records[$name] = ['id' => $identity, 'sha' => $hash, 'entry' => $article === null ? null : $this->entry($article)];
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

    // ───────────────────────── one article ─────────────────────────

    /**
     * The whole article, read fresh from its own file. Null when there is no
     * such article or its JSON does not pass the contract.
     *
     * @return array<string, mixed>|null
     */
    public function article(string $slug): ?array
    {
        if (! ArticleValidator::isValidSlug($slug)) {
            return null;
        }

        $file = $this->articleFile($slug);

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
     * A picture that may be sent to a browser: named by the article itself,
     * a real file inside the article's own folder, and truly the kind of
     * image its extension says. Null otherwise.
     *
     * @param  array<string, mixed>  $article  As returned by article().
     * @return array{path: string, mime: string, version: string}|null
     */
    public function image(string $slug, array $article, string $file): ?array
    {
        $referenced = false;

        foreach ((array) ($article['chapters'] ?? []) as $chapter) {
            if (($chapter['image'] ?? null) === $file) {
                $referenced = true;
                break;
            }
        }

        $path = $referenced ? $this->imageFile($slug, $file) : null;

        if ($path === null) {
            return null;
        }

        $expected = ArticleValidator::MIME_BY_EXTENSION[strtolower(pathinfo($file, PATHINFO_EXTENSION))] ?? null;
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
    private function articleFile(string $slug): ?string
    {
        $directory = $this->path.DIRECTORY_SEPARATOR.$slug;
        $file      = $directory.DIRECTORY_SEPARATOR.'story.json';

        if (is_link($directory) || ! is_dir($directory) || is_link($file) || ! is_file($file)) {
            return null;
        }

        return $file;
    }

    /** A numbered picture inside an article's own folder: never a link, never outside it. */
    private function imageFile(string $slug, string $file): ?string
    {
        if (! ArticleValidator::isValidSlug($slug) || preg_match(ArticleValidator::IMAGE_PATTERN, $file) !== 1) {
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

        if ($report['article'] === null) {
            $this->diagnose($slug, sha1($raw), $report['errors']);

            return null;
        }

        if ($report['warnings'] !== []) {
            $this->warn($slug, sha1($raw), $report['warnings']);
        }

        return $report['article'];
    }

    /**
     * What the shelf needs to know about an article.
     *
     * @param  array<string, mixed>  $article
     * @return array<string, mixed>
     */
    private function entry(array $article): array
    {
        $chapters = [];

        foreach ($article['chapters'] as $chapter) {
            $text = '';

            foreach ($chapter['lines'] as $line) {
                foreach ($line as $token) {
                    $text .= $token['text'];
                }
            }

            $chapters[] = $text;
        }

        return [
            'english_title' => $article['english_title'],
            'title'         => $article['title'],
            'date'          => $article['date'],
            'teaser'        => $article['teaser'],
            'hsk_level'     => $article['hsk_level'],
            'count'         => count($article['chapters']),
            'cover'         => $article['chapters'][0]['image'],
            'search'        => implode(' ', $chapters),
        ];
    }

    /**
     * Say why an article was left out, under its slug. Once an hour per
     * version of the file is enough.
     *
     * @param  list<array{path: string, message: string}>  $errors
     */
    private function diagnose(string $slug, string $hash, array $errors): void
    {
        try {
            if (! $this->cache->add('news-articles:skipped:'.$slug.':'.$hash, true, 3600)) {
                return;
            }
        } catch (Throwable $e) {
            // No cache: log every time rather than not at all.
        }

        Log::warning('News: article "'.$slug.'" was skipped because its story.json is not valid.', [
            'slug'     => $slug,
            'problems' => array_map(
                fn (array $error) => ($error['path'] !== '' ? $error['path'].': ' : '').$error['message'],
                array_slice($errors, 0, 10)
            ),
            'more'     => max(0, count($errors) - 10),
        ]);
    }

    /**
     * Note a problem that did not hide the article, such as an unusable HSK
     * level. Once an hour per version of the file is enough.
     *
     * @param  list<array{path: string, message: string}>  $warnings
     */
    private function warn(string $slug, string $hash, array $warnings): void
    {
        try {
            if (! $this->cache->add('news-articles:warned:'.$slug.':'.$hash, true, 3600)) {
                return;
            }
        } catch (Throwable $e) {
            // No cache: log every time rather than not at all.
        }

        Log::warning('News: article "'.$slug.'" is shown, but part of its story.json was ignored.', [
            'slug'     => $slug,
            'problems' => array_map(fn (array $warning) => $warning['path'].': '.$warning['message'], $warnings),
        ]);
    }

    // ───────────────────────── memory ─────────────────────────

    private function memoryKey(): string
    {
        return 'news-articles:shelf:v'.self::PARSER_VERSION.':'.md5($this->path);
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
            // The cache is a convenience. Without it every article is simply read again.
        }
    }
}
