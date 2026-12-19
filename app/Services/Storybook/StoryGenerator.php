<?php

namespace App\Services\Storybook;

use App\Models\User;
use Illuminate\Support\Facades\Log;
use JsonException;

/**
 * Coordinates one Storybook generation: build the input, make ONE call,
 * check the reply can be read, mark the off-list words, return it.
 *
 * First build: there is no content validator and no repair pass. The story
 * is returned as the model wrote it. The only checks are that the call
 * succeeded, the reply finished and it parses as a story with at least one
 * chapter -- enough to show an error instead of a broken page.
 *
 * Nothing is stored. The one log line holds numbers and codes only.
 */
final class StoryGenerator
{
    private AnthropicClient $client;

    private VocabularyClassifier $classifier;

    public function __construct(AnthropicClient $client, VocabularyClassifier $classifier)
    {
        $this->client     = $client;
        $this->classifier = $classifier;
    }

    /**
     * @param  list<string>  $preferredWords
     * @return array<string, mixed> The story, with `red` on every word token.
     *
     * @throws StorybookException
     */
    public function generate(User $user, Profile $profile, ?string $topic, int $chapterCount, array $preferredWords): array
    {
        $started = microtime(true);
        $usage   = [];

        try {
            if ($profile->isEmpty()) {
                throw new StorybookException('EMPTY_PROFILE', 'Add the characters you know first.', 422);
            }

            $fakePath = config('storybook.fake_response_path');

            if (is_string($fakePath) && $fakePath !== '') {
                $raw = $this->sample($fakePath, $chapterCount);
            } else {
                $result = $this->client->createStory(
                    $this->resource('system-prompt.txt'),
                    $this->input($profile, $topic, $chapterCount, $preferredWords),
                    $this->schema(),
                    (int) (config('storybook.max_tokens')[$chapterCount] ?? 64000),
                    (int) config('storybook.deadline_seconds', 600)
                );

                $raw   = $result['story'];
                $usage = $result['usage'];
            }

            $this->assertReadable($raw);

            $story = $this->classifier->annotate($raw, $profile->wordSet);
        } catch (StorybookException $e) {
            $this->log($user, $chapterCount, $e->errorCode, $started, $usage, [], $e->detail);

            throw $e;
        }

        $this->log($user, $chapterCount, 'OK', $started, $usage, $this->classifier->chapterCounts($story));

        return $story;
    }

    /**
     * The single JSON data message. The baseline is this learner's own
     * eligible HSK word list, built from their saved characters.
     *
     * @param  list<string>  $preferredWords
     * @return array<string, mixed>
     */
    private function input(Profile $profile, ?string $topic, int $chapterCount, array $preferredWords): array
    {
        $input = [
            'topic'           => $topic ?? '',
            'chapter_count'   => $chapterCount,
            'preferred_words' => array_values($preferredWords),
            'baseline'        => $profile->words(),
        ];

        try {
            $bytes = strlen(json_encode($input, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
        } catch (JsonException $e) {
            throw new StorybookException('BAD_INPUT', 'The story request could not be prepared.', 500);
        }

        if ($bytes > (int) config('storybook.max_input_bytes', 200000)) {
            throw new StorybookException('PROFILE_TOO_LARGE', 'Your word list is too large to send in one request.', 422);
        }

        return $input;
    }

    private function schema(): object
    {
        try {
            // Decoded as objects so it is re-encoded exactly as written.
            $schema = json_decode($this->resource('storybook-v1.schema.json'), false, 64, JSON_THROW_ON_ERROR);
        } catch (JsonException $e) {
            throw new StorybookException('NOT_CONFIGURED', 'Storybook is not set up yet: the story schema could not be read.', 500);
        }

        if (! is_object($schema)) {
            throw new StorybookException('NOT_CONFIGURED', 'Storybook is not set up yet: the story schema could not be read.', 500);
        }

        return $schema;
    }

    private function resource(string $file): string
    {
        $path = resource_path('storybook/v1/'.$file);

        if (! is_file($path)) {
            throw new StorybookException('NOT_CONFIGURED', 'Storybook is not set up yet: a prompt file is missing.', 500);
        }

        return trim((string) file_get_contents($path));
    }

    /**
     * Local development only: read a story from a JSON file instead of
     * calling the model (config storybook.fake_response_path).
     *
     * @return array<string, mixed>
     */
    private function sample(string $path, int $chapterCount): array
    {
        // A relative path is taken from the project root.
        if (! str_starts_with($path, '/')) {
            $path = base_path($path);
        }

        if (! is_file($path)) {
            throw new StorybookException('NOT_CONFIGURED', 'The sample story file was not found.', 500);
        }

        try {
            $story = json_decode((string) file_get_contents($path), true, 64, JSON_THROW_ON_ERROR);
        } catch (JsonException $e) {
            throw new StorybookException('INVALID_JSON', 'The sample story could not be read.', 500);
        }

        // A short read shows the first chapter of the sample.
        if (is_array($story) && $chapterCount === 1 && is_array($story['chapters'] ?? null)) {
            $story['chapters'] = array_slice($story['chapters'], 0, 1);
        }

        return is_array($story) ? $story : [];
    }

    /**
     * Not content validation: only what the reader needs in order to open.
     *
     * @param  mixed  $story
     */
    private function assertReadable($story): void
    {
        $chapters = is_array($story) ? ($story['chapters'] ?? null) : null;

        if (! is_array($chapters) || $chapters === []) {
            throw new StorybookException('INVALID_STORY', 'The story came back empty. Please try again.', 502);
        }

        foreach ($chapters as $chapter) {
            if (! is_array($chapter) || ! is_array($chapter['lines'] ?? null) || $chapter['lines'] === []) {
                throw new StorybookException('INVALID_STORY', 'The story came back incomplete. Please try again.', 502);
            }
        }
    }

    /**
     * One content-free line per request: who, how big, how long, how it
     * ended. No topic, no words, no story text.
     *
     * @param  array<string, int|null>  $usage
     * @param  list<array{han: int, red: int}>  $chapters
     */
    private function log(User $user, int $chapterCount, string $outcome, float $started, array $usage, array $chapters, ?string $detail = null): void
    {
        Log::info('storybook.generate', array_filter([
            'user_id'         => $user->id,
            'chapter_count'   => $chapterCount,
            'outcome'         => $outcome,
            'model'           => config('anthropic.storybook_model'),
            'effort'          => config('storybook.effort'),
            'ms'              => (int) round((microtime(true) - $started) * 1000),
            'input_tokens'    => $usage['input_tokens'] ?? null,
            'output_tokens'   => $usage['output_tokens'] ?? null,
            'thinking_tokens' => $usage['thinking_tokens'] ?? null,
            'chapter_han'     => $chapters ? array_column($chapters, 'han') : null,
            'chapter_red'     => $chapters ? array_column($chapters, 'red') : null,
            'detail'          => $detail,
        ], fn ($value) => $value !== null));
    }
}
