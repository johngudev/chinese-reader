<?php

namespace App\Services\Storybook\Library;

use Normalizer;
use stdClass;

/**
 * Checks one story.json against the Storybook content contract and
 * returns a clean, NFC-normalised copy of the story.
 *
 * The rules mirror contract/story.schema.json (closed objects, required
 * keys, token shapes) plus the checks a schema cannot express: one pinyin
 * syllable per character and a real calendar date.
 *
 * Only the JSON is judged here. Pictures are looked at separately, when
 * they are shown or served, so a story whose art is still uploading is
 * already readable.
 *
 * Nothing here knows about a reader. A story that carries learner state
 * (red, known, user_id ...) is refused.
 */
final class StoryValidator
{
    public const SLUG_MAX = 120;

    /** Lowercase ASCII letters and digits joined by single hyphens. */
    public const SLUG_PATTERN = '/\A[a-z0-9]+(?:-[a-z0-9]+)*\z/';

    /** A numbered image basename: 01.jpg, 02.webp ... Never a path or a URL. */
    public const IMAGE_PATTERN = '/\A[0-9]{2,}\.(jpg|jpeg|png|webp)\z/';

    public const MIME_BY_EXTENSION = [
        'jpg'  => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'png'  => 'image/png',
        'webp' => 'image/webp',
    ];

    /** 2 MiB of JSON is far beyond any real story. */
    public const MAX_BYTES = 2097152;

    /** Keys that describe one reader. They never belong in shared content. */
    private const LEARNER_KEYS = ['red', 'known', 'new', 'user_id', 'user', 'completed', 'status'];

    /** HSK levels a text may declare. */
    public const HSK_LEVEL_MIN = 1;

    public const HSK_LEVEL_MAX = 9;

    /** @var list<array{path: string, message: string}> */
    private array $errors = [];

    /**
     * Problems worth logging that do not hide the story.
     *
     * @var list<array{path: string, message: string}>
     */
    private array $warnings = [];

    public static function isValidSlug(string $slug): bool
    {
        return strlen($slug) <= self::SLUG_MAX && preg_match(self::SLUG_PATTERN, $slug) === 1;
    }

    /**
     * @param  string  $raw  The bytes of story.json.
     * @return array{story: array<string, mixed>|null, errors: list<array{path: string, message: string}>, warnings: list<array{path: string, message: string}>}
     */
    public function validate(string $raw): array
    {
        $this->errors   = [];
        $this->warnings = [];

        if (strlen($raw) > self::MAX_BYTES) {
            $this->fail('', 'story.json is larger than '.self::MAX_BYTES.' bytes.');

            return $this->result(null);
        }

        if (strncmp($raw, "\xEF\xBB\xBF", 3) === 0) {
            $raw = substr($raw, 3);   // tolerate a byte-order mark
        }

        if (! mb_check_encoding($raw, 'UTF-8')) {
            $this->fail('', 'story.json is not valid UTF-8.');

            return $this->result(null);
        }

        // Decoded as objects so a JSON object and a JSON array stay distinct.
        $data = json_decode($raw, false, 32);

        if (json_last_error() !== JSON_ERROR_NONE) {
            $this->fail('', 'story.json is not valid JSON: '.json_last_error_msg().'.');

            return $this->result(null);
        }

        $story = $this->story($data);

        return $this->result($this->errors === [] ? $story : null);
    }

    // ───────────────────────── structure ─────────────────────────

    /**
     * @param  mixed  $data
     * @return array<string, mixed>|null
     */
    private function story($data): ?array
    {
        if (! $this->closedObject($data, ['english_title', 'title', 'date', 'teaser', 'chapters'], '', ['hsk_level', 'collection', 'lesson_number'])) {
            return null;
        }

        // A numbered textbook lesson belongs to its collection alone.
        if (property_exists($data, 'collection') || property_exists($data, 'lesson_number')) {
            if (! is_string($data->collection ?? null) || ! self::isValidSlug($data->collection)) {
                $this->fail('collection', 'Expected a collection slug.');
            }
            if (! is_int($data->lesson_number ?? null) || $data->lesson_number < 1) {
                $this->fail('lesson_number', 'Expected a positive whole number.');
            }
            if (isset($data->hsk_level)) {
                $this->fail('hsk_level', 'A collection lesson cannot also have an HSK level.');
            }
        }

        $story = [
            'english_title' => $this->text($data->english_title, 'english_title'),
            'title'         => $this->sequence($data->title, 'title'),
            'hsk_level'     => $this->hskLevel($data->hsk_level ?? null, 'hsk_level'),
            'collection'    => $data->collection ?? null,
            'lesson_number' => $data->lesson_number ?? null,
            'date'          => $this->date($data->date, 'date'),
            'teaser'        => $this->text($data->teaser, 'teaser'),
            'chapters'      => [],
        ];

        if (! is_array($data->chapters) || $data->chapters === []) {
            $this->fail('chapters', 'chapters must be a non-empty list.');

            return $story;
        }

        foreach ($data->chapters as $index => $chapter) {
            $story['chapters'][] = $this->chapter($chapter, 'chapters.'.$index);
        }

        return $story;
    }

    /**
     * @param  mixed  $data
     * @return array<string, mixed>
     */
    private function chapter($data, string $path): array
    {
        if (! $this->closedObject($data, ['title', 'english_title', 'image', 'lines', 'translation', 'focus'], $path)) {
            return [];
        }

        $chapter = [
            'title'         => $this->sequence($data->title, $path.'.title'),
            'english_title' => $this->text($data->english_title, $path.'.english_title'),
            'image'         => $this->imageName($data->image, $path.'.image'),
            'lines'         => [],
            'translation'   => $this->text($data->translation, $path.'.translation'),
            'focus'         => [],
        ];

        if (! is_array($data->lines) || $data->lines === []) {
            $this->fail($path.'.lines', 'lines must be a non-empty list.');
        } else {
            foreach ($data->lines as $l => $line) {
                $chapter['lines'][] = $this->sequence($line, $path.'.lines.'.$l);
            }
        }

        if (! is_array($data->focus)) {
            $this->fail($path.'.focus', 'focus must be a list (it may be empty).');
        } else {
            foreach ($data->focus as $f => $note) {
                $chapter['focus'][] = $this->focus($note, $path.'.focus.'.$f);
            }
        }

        return $chapter;
    }

    /**
     * @param  mixed  $data
     * @return array<string, mixed>
     */
    private function focus($data, string $path): array
    {
        if (! $this->closedObject($data, ['term', 'pinyin', 'meaning', 'example'], $path)) {
            return [];
        }

        $term   = $this->text($data->term, $path.'.term');
        $pinyin = $this->syllables($data->pinyin, $path.'.pinyin');

        if ($term !== '' && $pinyin !== [] && mb_strlen($term, 'UTF-8') !== count($pinyin)) {
            $this->fail($path.'.pinyin', 'Needs one syllable per character of "'.$term.'": '.mb_strlen($term, 'UTF-8').' expected, '.count($pinyin).' given.');
        }

        return [
            'term'    => $term,
            'pinyin'  => $pinyin,
            'meaning' => $this->text($data->meaning, $path.'.meaning'),
            'example' => $this->sequence($data->example, $path.'.example'),
        ];
    }

    /**
     * An ordered, non-empty list of tokens.
     *
     * @param  mixed  $data
     * @return list<array{kind: string, text: string, py: list<string>, gloss: string}>
     */
    private function sequence($data, string $path): array
    {
        if (! is_array($data) || $data === []) {
            $this->fail($path, 'Must be a non-empty list of tokens.');

            return [];
        }

        $tokens = [];

        foreach ($data as $index => $token) {
            $tokens[] = $this->token($token, $path.'.'.$index);
        }

        return $tokens;
    }

    /**
     * @param  mixed  $data
     * @return array{kind: string, text: string, py: list<string>, gloss: string}
     */
    private function token($data, string $path): array
    {
        $blank = ['kind' => '', 'text' => '', 'py' => [], 'gloss' => ''];

        if (! $this->closedObject($data, ['kind', 'text', 'py', 'gloss'], $path)) {
            return $blank;
        }

        $kind = $data->kind;

        if (! in_array($kind, ['word', 'punct', 'name', 'space'], true)) {
            $this->fail($path.'.kind', 'kind must be word, punct, name or space.');

            return $blank;
        }

        if ($kind === 'word') {
            $text  = $this->text($data->text, $path.'.text');
            $py    = $this->syllables($data->py, $path.'.py');
            $gloss = $this->text($data->gloss, $path.'.gloss');

            if ($text !== '' && $py !== [] && mb_strlen($text, 'UTF-8') !== count($py)) {
                $this->fail($path.'.py', 'Needs one syllable per character of "'.$text.'": '.mb_strlen($text, 'UTF-8').' expected, '.count($py).' given.');
            }

            return ['kind' => 'word', 'text' => $text, 'py' => $py, 'gloss' => $gloss];
        }

        // punct, name and space are plain text: no pinyin, no gloss.
        $text = $data->text;

        if (! is_string($text) || $text === '') {
            $this->fail($path.'.text', 'text must be a non-empty string.');
            $text = '';
        }

        if ($data->py !== []) {
            $this->fail($path.'.py', 'py must be an empty list for '.$kind.' tokens.');
        }

        if ($data->gloss !== '') {
            $this->fail($path.'.gloss', 'gloss must be an empty string for '.$kind.' tokens.');
        }

        return ['kind' => $kind, 'text' => $this->nfc($text), 'py' => [], 'gloss' => ''];
    }

    // ───────────────────────── leaf values ─────────────────────────

    /**
     * An object with all of these keys, and perhaps some of the optional
     * ones. Anything else is refused, and a key that stores learner state
     * gets its own message.
     *
     * @param  mixed  $data
     * @param  list<string>  $keys  Required.
     * @param  list<string>  $optional  Allowed, but may be absent.
     */
    private function closedObject($data, array $keys, string $path, array $optional = []): bool
    {
        if (! $data instanceof stdClass) {
            $this->fail($path, 'Must be an object.');

            return false;
        }

        $ok = true;

        foreach (array_keys(get_object_vars($data)) as $key) {
            $key = (string) $key;

            if (in_array($key, $keys, true) || in_array($key, $optional, true)) {
                continue;
            }

            $ok = false;
            $this->fail(
                $this->join($path, $key),
                in_array($key, self::LEARNER_KEYS, true)
                    ? '"'.$key.'" describes one reader and must not be stored in a shared story.'
                    : 'Unexpected property.'
            );
        }

        foreach ($keys as $key) {
            if (! property_exists($data, $key)) {
                $ok = false;
                $this->fail($this->join($path, $key), 'Required.');
            }
        }

        return $ok;
    }

    /**
     * A string with at least one non-space character, NFC-normalised.
     *
     * @param  mixed  $value
     */
    private function text($value, string $path): string
    {
        if (! is_string($value) || preg_match('/\S/u', $value) !== 1) {
            $this->fail($path, 'Must be a non-blank string.');

            return '';
        }

        return $this->nfc($value);
    }

    /**
     * A non-empty list of non-blank pinyin syllables, NFC-normalised.
     *
     * @param  mixed  $value
     * @return list<string>
     */
    private function syllables($value, string $path): array
    {
        if (! is_array($value) || $value === []) {
            $this->fail($path, 'Must be a non-empty list of syllables.');

            return [];
        }

        $syllables = [];

        foreach ($value as $index => $syllable) {
            if (! is_string($syllable) || preg_match('/\S/u', $syllable) !== 1) {
                $this->fail($path.'.'.$index, 'Must be a non-blank string.');

                return [];
            }

            $syllables[] = $this->nfc($syllable);
        }

        return $syllables;
    }

    /**
     * A real calendar date written YYYY-MM-DD.
     *
     * @param  mixed  $value
     */
    private function date($value, string $path): string
    {
        if (is_string($value)
            && preg_match('/\A(\d{4})-(\d{2})-(\d{2})\z/', $value, $m) === 1
            && checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
            return $value;
        }

        $this->fail($path, 'Must be a real calendar date written YYYY-MM-DD.');

        return '';
    }

    /**
     * The HSK level the story was written for: a whole number from 1 to 9.
     * Null when none is given. A bad value also counts as none: it is
     * reported, but a wrong tag never hides the story.
     *
     * @param  mixed  $value
     */
    private function hskLevel($value, string $path): ?int
    {
        if ($value === null) {
            return null;
        }

        if (is_int($value) && $value >= self::HSK_LEVEL_MIN && $value <= self::HSK_LEVEL_MAX) {
            return $value;
        }

        $this->warnings[] = [
            'path'    => $path,
            'message' => 'Must be a whole number from '.self::HSK_LEVEL_MIN.' to '.self::HSK_LEVEL_MAX.'. Treated as no level.',
        ];

        return null;
    }

    /**
     * Only a bare, numbered basename is accepted, so a path, a URL or
     * "../" can never get through.
     *
     * @param  mixed  $value
     */
    private function imageName($value, string $path): string
    {
        if (! is_string($value) || preg_match(self::IMAGE_PATTERN, $value) !== 1) {
            $this->fail($path, 'Must be a numbered image file name such as 01.jpg (jpg, jpeg, png or webp). Paths and URLs are not accepted.');

            return '';
        }

        return $value;
    }

    // ───────────────────────── helpers ─────────────────────────

    private function nfc(string $value): string
    {
        $normalised = Normalizer::normalize($value, Normalizer::FORM_C);

        return is_string($normalised) ? $normalised : $value;
    }

    private function join(string $path, string $key): string
    {
        return $path === '' ? $key : $path.'.'.$key;
    }

    private function fail(string $path, string $message): void
    {
        $this->errors[] = ['path' => $path, 'message' => $message];
    }

    /**
     * @param  array<string, mixed>|null  $story
     * @return array{story: array<string, mixed>|null, errors: list<array{path: string, message: string}>, warnings: list<array{path: string, message: string}>}
     */
    private function result(?array $story): array
    {
        return ['story' => $story, 'errors' => $this->errors, 'warnings' => $this->warnings];
    }
}
