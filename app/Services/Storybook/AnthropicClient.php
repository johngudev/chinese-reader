<?php

namespace App\Services\Storybook;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use JsonException;
use Throwable;

/**
 * One call to the Anthropic Messages API that returns a story as decoded
 * JSON. It reads the response and nothing else: no database writes, no
 * files, no session.
 *
 * Model: config('anthropic.storybook_model'). The current Claude models
 * think before they answer (adaptive thinking, on by default), so:
 *   - `output_config.effort` controls how much it thinks;
 *   - thinking counts toward `max_tokens`;
 *   - the reply can open with thinking blocks, so text is picked by type;
 *   - no `thinking`, `temperature`, `top_p` or `top_k` field is sent.
 */
final class AnthropicClient
{
    private const ENDPOINT = 'https://api.anthropic.com/v1/messages';

    /**
     * @param  array<string, mixed>  $input  The JSON data message (topic, chapter_count, preferred_words, baseline).
     * @param  object  $schema  The story JSON schema, decoded as an object.
     * @return array{story: array<string, mixed>, usage: array<string, int|null>}
     *
     * @throws StorybookException
     */
    public function createStory(string $systemPrompt, array $input, object $schema, int $maxTokens, int $timeoutSeconds): array
    {
        $key = config('anthropic.key');

        if (! is_string($key) || $key === '') {
            throw new StorybookException('NOT_CONFIGURED', 'Storybook is not set up yet: the Anthropic API key is missing.', 500);
        }

        try {
            $content = json_encode($input, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        } catch (JsonException $e) {
            throw new StorybookException('BAD_INPUT', 'The story request could not be prepared.', 500);
        }

        $payload = [
            'model'      => config('anthropic.storybook_model'),
            'max_tokens' => $maxTokens,
            'system'     => $systemPrompt,
            'messages'   => [
                ['role' => 'user', 'content' => $content],
            ],
            'output_config' => [
                'effort' => config('storybook.effort', 'medium'),
                'format' => [
                    'type'   => 'json_schema',
                    'schema' => $schema,
                ],
            ],
        ];

        try {
            $response = Http::withHeaders([
                    'x-api-key'         => $key,
                    'anthropic-version' => '2023-06-01',
                ])
                ->connectTimeout(10)
                ->timeout(max(15, $timeoutSeconds))
                ->post(self::ENDPOINT, $payload);
        } catch (ConnectionException $e) {
            // Never pass the exception message on: keep this content-free.
            if (str_contains($e->getMessage(), 'cURL error 28')) {
                throw new StorybookException('TIMEOUT', 'The story took too long to write. Please try again.', 504);
            }

            throw new StorybookException('UNREACHABLE', 'Claude could not be reached. Please try again.', 502);
        } catch (Throwable $e) {
            throw new StorybookException('PROVIDER_ERROR', 'The request to Claude failed. Please try again.', 502);
        }

        if ($response->status() === 429) {
            $retryAfter = (int) $response->header('retry-after');

            throw new StorybookException(
                'RATE_LIMITED',
                'Claude is rate-limiting requests right now. Please wait a moment and try again.',
                429,
                null,
                $retryAfter > 0 ? $retryAfter : null
            );
        }

        if ($response->failed()) {
            // The provider's error type and message describe the request, not
            // the story, so they are safe to show the admin running the pilot.
            $detail = trim(sprintf(
                'Claude API %d %s: %s',
                $response->status(),
                (string) $response->json('error.type', ''),
                mb_substr((string) $response->json('error.message', 'request failed'), 0, 300)
            ));

            throw new StorybookException('PROVIDER_ERROR', 'Claude returned an error. Please try again.', 502, $detail);
        }

        $stopReason = $response->json('stop_reason');

        if ($stopReason === 'refusal') {
            throw new StorybookException('REFUSED', 'Claude declined to write this story. Try a different story idea.', 502);
        }

        if ($stopReason === 'max_tokens') {
            throw new StorybookException('TRUNCATED', 'The story was cut off before it finished. Please try again.', 502);
        }

        if ($stopReason !== 'end_turn') {
            throw new StorybookException('PROVIDER_ERROR', 'Claude stopped early. Please try again.', 502, 'stop_reason: '.(string) $stopReason);
        }

        // The reply can open with thinking blocks: collect the text blocks by type.
        $text = collect($response->json('content', []))
            ->where('type', 'text')
            ->pluck('text')
            ->implode('');

        if (strlen($text) > (int) config('storybook.max_story_bytes', 262144)) {
            throw new StorybookException('TOO_LARGE', 'The story came back larger than expected. Please try again.', 502);
        }

        try {
            $story = json_decode($text, true, 64, JSON_THROW_ON_ERROR);
        } catch (JsonException $e) {
            throw new StorybookException('INVALID_JSON', 'The story could not be read. Please try again.', 502);
        }

        if (! is_array($story)) {
            throw new StorybookException('INVALID_JSON', 'The story could not be read. Please try again.', 502);
        }

        return [
            'story' => $story,
            'usage' => [
                'input_tokens'    => $response->json('usage.input_tokens'),
                'output_tokens'   => $response->json('usage.output_tokens'),
                'thinking_tokens' => $response->json('usage.output_tokens_details.thinking_tokens'),
            ],
        ];
    }
}
