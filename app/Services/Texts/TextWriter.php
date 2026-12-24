<?php

namespace App\Services\Texts;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Sends a TextPrompt to the API and checks the JSON that comes back. The
 * API guarantees the shape of the JSON, not that the content is right.
 * When a check fails, the AI is asked once for a corrected text.
 */
final class TextWriter
{
    /** Seconds for the whole job. Web servers often give up at 60. */
    private const TIME_LIMIT = 55;

    /** Ask for a correction only with at least this many seconds left. */
    private const TIME_FOR_CORRECTION = 15;

    /**
     * @return array{reply: array, problems: list<string>, retried: bool, seconds: float, input_tokens: int, output_tokens: int}
     *
     * @throws RuntimeException when the API fails or gives no complete text.
     */
    public function write(TextPrompt $prompt): array
    {
        $start    = microtime(true);
        $timeLeft = fn (): int => (int) (self::TIME_LIMIT - (microtime(true) - $start));
        $messages = [['role' => 'user', 'content' => $prompt->message()]];

        [$reply, $raw, $usage] = $this->ask($prompt, $messages, $timeLeft());
        $problems = $this->problems($prompt, $reply);
        $retry    = $problems && $timeLeft() >= self::TIME_FOR_CORRECTION;

        if ($retry) {
            $messages[] = ['role' => 'assistant', 'content' => $raw];
            $messages[] = ['role' => 'user', 'content' => "Fix these problems and answer with the whole corrected text:\n- ".implode("\n- ", $problems)];

            try {
                [$second, , $more] = $this->ask($prompt, $messages, $timeLeft());
                $usage = [$usage[0] + $more[0], $usage[1] + $more[1]];
                $left  = $this->problems($prompt, $second);

                // Keep the correction only if it is better.
                if (count($left) < count($problems)) {
                    [$reply, $problems] = [$second, $left];
                }
            } catch (RuntimeException $e) {
                report($e);   // the first text is still readable
            }
        }

        return [
            'reply'         => $reply,
            'problems'      => $problems,
            'retried'       => $retry,
            'seconds'       => round(microtime(true) - $start, 1),
            'input_tokens'  => $usage[0],
            'output_tokens' => $usage[1],
        ];
    }

    /** The text as generated_texts.generated_text holds it: Chinese, <hr>, English. */
    public static function compile(array $reply): string
    {
        return trim($reply['chinese'])."\n<hr>\n".trim($reply['english']);
    }

    /**
     * The words of a text in the form the text page reads, the same form as
     * getDefinitions() gives. Words the reader does not know are flagged.
     *
     * If the words do not add up to the text (rare: a correction failed too),
     * the dictionary splits the text instead.
     *
     * @return list<array<string, mixed>>
     */
    public static function definitions(TextPrompt $prompt, array $reply): array
    {
        if (! self::addsUp($reply)) {
            return $prompt->markNew(getDefinitions(trim($reply['chinese'])));
        }

        $definitions = [];

        foreach ($reply['lines'] as $i => $line) {
            if ($i > 0) {
                $definitions[] = ['word' => "\n", 'entries' => []];
            }

            foreach ($line as $word) {
                $chinese = (bool) preg_match(TextPrompt::HAN, $word['w']);

                $definitions[] = [
                    'word'    => $word['w'],
                    'entries' => $chinese ? [['pinyin' => $word['p'], 'english' => $word['m']]] : [],
                ];
            }
        }

        return $prompt->markNew($definitions);
    }

    /** Do the words, joined together, give exactly the text? Spaces don't count. */
    private static function addsUp(array $reply): bool
    {
        $squeeze = fn (string $text) => preg_replace('/\s+/u', '', $text);

        return $squeeze(implode('', array_column(array_merge(...$reply['lines']), 'w'))) === $squeeze($reply['chinese']);
    }

    /**
     * Words in the text the reader does not know, without the words to learn.
     *
     * @return list<string>
     */
    private static function otherWords(TextPrompt $prompt, array $reply): array
    {
        $other = [];

        foreach (array_merge(...$reply['lines']) as $word) {
            if (preg_match(TextPrompt::HAN, $word['w']) && ! $prompt->knows($word['w']) && ! in_array($word['w'], $prompt->learn, true)) {
                $other[$word['w']] = true;
            }
        }

        return array_map('strval', array_keys($other));
    }

    /**
     * What is wrong with a text, in words the AI can act on. Empty = good.
     *
     * @return list<string>
     */
    public function problems(TextPrompt $prompt, array $reply): array
    {
        $problems = [];
        $words    = array_merge(...$reply['lines']);

        if (! preg_match(TextPrompt::HAN, $reply['chinese'])) {
            return ['"chinese" has no Chinese text.'];
        }

        if (! self::addsUp($reply)) {
            $problems[] = 'The words in "lines", joined together, are not exactly the text in "chinese".';
        }

        $examples = array_merge(...array_map(fn ($item) => [$item, ...$item['example']], $reply['learn']));
        $pinyin   = [];
        foreach ([...$words, ...$examples] as $word) {
            $characters = preg_match_all(TextPrompt::HAN, $word['w']);
            $syllables  = count(preg_split('/\s+/u', trim($word['p']), -1, PREG_SPLIT_NO_EMPTY));

            // 儿 may be written onto the syllable before it: 面条儿 = miàn tiáor.
            $fewest = $characters - mb_substr_count($word['w'], '儿');

            if ($characters && ($syllables > $characters || $syllables < max(1, $fewest))) {
                $pinyin[$word['w']] = $word['w'].' ("'.$word['p'].'")';
            }
        }
        if ($pinyin) {
            $problems[] = 'The pinyin needs one syllable per character, separated by spaces: '.implode(', ', $pinyin).'.';
        }

        $other = self::otherWords($prompt, $reply);
        if (count($other) > TextPrompt::MAX_OTHER_WORDS) {
            $problems[] = 'Too many words from outside both lists: '.implode(' ', $other).'. Use at most '.TextPrompt::MAX_OTHER_WORDS.' of them.';
        }

        $used = array_intersect($prompt->learn, array_column($words, 'w'));
        if (count($used) < $prompt->learnAtLeast) {
            $problems[] = "The text must use at least {$prompt->learnAtLeast} of the WORDS TO LEARN, each kept as one word.";
        }
        if (array_diff($used, array_column($reply['learn'], 'w')) || array_diff(array_column($reply['learn'], 'w'), $used)) {
            $problems[] = '"learn" must list exactly the WORDS TO LEARN that are in the text: '.implode(' ', $used).'.';
        }

        return $problems;
    }

    /**
     * One API call.
     *
     * @return array{0: array, 1: string, 2: array{0: int, 1: int}} the text, its raw JSON, [input tokens, output tokens]
     */
    private function ask(TextPrompt $prompt, array $messages, int $seconds): array
    {
        try {
            $response = Http::withHeaders([
                'x-api-key'         => env('X_API_KEY'),
                'anthropic-version' => '2023-06-01',
            ])->timeout($seconds)->post('https://api.anthropic.com/v1/messages', [
                'model'         => config('anthropic.text_model'),
                'max_tokens'    => 10000,   // thinking counts too
                'system'        => $prompt->system(),
                'messages'      => $messages,
                'output_config' => [
                    'effort' => config('anthropic.text_effort'),
                    'format' => ['type' => 'json_schema', 'schema' => $prompt->schema()],
                ],
            ]);
        } catch (ConnectionException $e) {
            throw new RuntimeException('The API did not answer in time.', 0, $e);
        }

        if ($response->failed()) {
            throw new RuntimeException('The API answered '.$response->status().': '.$response->json('error.message', 'no message'));
        }
        if ($response->json('stop_reason') !== 'end_turn') {
            throw new RuntimeException('The AI stopped early ('.$response->json('stop_reason').').');
        }

        // The answer can open with a thinking block: take the text blocks.
        $raw   = collect($response->json('content'))->where('type', 'text')->implode('text', '');
        $reply = json_decode($raw, true);

        if (! is_array($reply) || empty($reply['chinese']) || ! isset($reply['english'], $reply['learn']) || empty($reply['lines'])) {
            throw new RuntimeException('The AI did not answer with a complete text.');
        }

        return [$reply, $raw, [(int) $response->json('usage.input_tokens'), (int) $response->json('usage.output_tokens')]];
    }
}
