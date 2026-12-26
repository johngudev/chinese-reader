<?php

namespace App\Services\Texts;

use App\Services\HskVocabularyService;

/**
 * The prompt for one generated text. It has two parts:
 *
 *   system()   fixed rules, the same for every text
 *   message()  the order for this text: one line per choice, so no choice
 *              can overwrite another
 *
 * schema() is the JSON the AI must answer with. Nothing here calls the API;
 * see TextWriter.
 */
final class TextPrompt
{
    /** One Chinese character. Not \p{Han}: newer PHP versions count 。 as Han too. */
    public const HAN = '/[\x{3007}\x{3400}-\x{4DBF}\x{4E00}-\x{9FFF}]/u';

    /** Different words a text may use that the reader does not know. */
    public const MAX_OTHER_WORDS = 3;

    /** The generator estimates reading level using HSK 1-4. */
    private const LEVELS = [1, 2, 3, 4];

    /** How many words to learn the AI may choose from. */
    private const LEARN_CHOICES = 6;

    private const TYPES = [
        'story'    => 'a short story',
        'article'  => 'a short informational article',
        'dialogue' => 'a dialogue between two people, only the words they say, one speaker per line',
        'diary'    => 'a first-person diary entry',
        'anecdote' => 'a short personal anecdote',
    ];

    /** What "Default" picks from. Dialogue only when the reader asks for it. */
    private const DEFAULT_TYPES = ['story', 'article', 'diary', 'anecdote'];

    /** @var array<string, true> Every word the reader knows, any level. */
    public array $known = [];

    /** @var list<string> The known words sent to the AI: HSK 1-4, in list order. */
    public array $sent = [];

    /** @var list<string> Words to learn: the AI uses those that fit best. */
    public array $learn = [];

    /** How many of $learn a text must use. */
    public int $learnAtLeast;

    public int $level;

    public string $type;

    public string $topic;

    /**
     * @param  array<string, string>  $statuses  User::hskWordStatuses(): word => 'known' or 'learning'
     * @param  string|null  $topic  what the reader typed; empty = a random topic
     * @param  string|null  $type  'story', 'article' or 'dialogue'; anything else = a random type
     * @param  list<string>  $focusWords  the reader's own choice of words to learn
     */
    public function __construct(array $statuses, ?string $topic = null, ?string $type = null, array $focusWords = [])
    {
        $byLevel = [];
        foreach ([...self::LEVELS, 5] as $level) {
            $byLevel[$level] = app(HskVocabularyService::class)->wordsForLevel($level);
        }

        $learning = array_map('strval', array_keys($statuses, 'learning', true));
        $known    = array_map('strval', array_keys($statuses, 'known', true));

        // A reader who has not marked anything as known starts with HSK 1.
        $this->known = array_fill_keys($known ?: array_diff($byLevel[1], $learning), true);

        $this->level = 1;
        foreach (self::LEVELS as $level) {
            $mine = array_filter($byLevel[$level], fn ($word) => isset($this->known[$word]));
            $this->sent = [...$this->sent, ...array_values($mine)];

            // The reader's level: the highest one they know at least half of.
            if (count($mine) * 2 >= count($byLevel[$level])) {
                $this->level = $level;
            }
        }
        $this->sent = array_values(array_unique($this->sent));

        $this->learn        = $focusWords ? array_values($focusWords) : $this->wordsToLearn($learning, $byLevel);
        $this->learnAtLeast = $focusWords ? 1 : min(2, count($this->learn));

        $this->type = self::TYPES[$type] ?? self::TYPES[self::DEFAULT_TYPES[array_rand(self::DEFAULT_TYPES)]];

        $topic  = trim((string) preg_replace('/\s+/u', ' ', (string) $topic));
        $topics = config($this->level <= 2 ? 'topics.easy_topics' : 'topics.topics');
        $this->topic = $topic !== '' ? $topic : $topics[array_rand($topics)];
    }

    public function system(): string
    {
        $max = self::MAX_OTHER_WORDS;

        return <<<PROMPT
        You write short Chinese reading texts for a language learner.

        WORDS
        - Build the text from KNOWN WORDS.
        - Use words from WORDS TO LEARN as the order says. Put each one where the sentence helps make its meaning clear.
        - Use at most {$max} different words from outside both lists, and only when the topic or natural Chinese needs them.
        - Knowing the characters is not knowing the word: 生 and 气 in the list do not make 生气 known.
        - Write people's names in English letters.

        WRITING
        - Natural Simplified Chinese, as a native speaker would write it.
        - Stay on one topic. Each sentence follows from the one before.
        - Keep the grammar at LEVEL or below.
        - No title. Begin with the first sentence.
        - End when the text is complete. No twist, moral or summary.
        - If the word lists cannot cover the topic, write about the closest thing they can cover.

        SPLITTING
        - Split the text into words as a learner's dictionary would list them.
        - Where a KNOWN WORD fits the meaning, keep it as one word.
        - Each punctuation mark is an item of its own, with empty "p" and "m". English names have an empty "p".
        - "p" is pinyin with tone marks: one syllable per character, separated by spaces (搬家 = "bān jiā", 面条儿 = "miàn tiáo r").
        - "m" is a short English meaning that fits this sentence.

        ANSWER
        - "chinese": the whole text, with a line break between lines. Write this first.
        - "english": a natural translation, with the same line breaks.
        - "lines": the same text again, split into words, line by line. Joined together, the words must give exactly "chinese".
        - "learn": the WORDS TO LEARN that you used, each with one short new example sentence made of KNOWN WORDS.
        PROMPT;
    }

    public function message(): string
    {
        $length = $this->level === 1 ? '60-80' : '80-100';
        $use    = $this->learnAtLeast === 1
            ? 'use at least 1, and more if they fit'
            : 'use the '.$this->learnAtLeast.' that fit the topic best';

        return implode("\n", [
            "LEVEL: HSK {$this->level}",
            "LENGTH: {$length} characters, in 4-7 short lines",
            "TYPE: {$this->type}",
            "TOPIC: {$this->topic}",
            "WORDS TO LEARN ({$use}): ".implode(' ', $this->learn),
            'KNOWN WORDS: '.implode(' ', $this->sent),
        ]);
    }

    /** The shape of the answer. Field names are short because they repeat for every word. */
    public function schema(): array
    {
        $text   = ['type' => 'string'];
        $object = fn (array $fields) => [
            'type'                 => 'object',
            'properties'           => $fields,
            'required'             => array_keys($fields),
            'additionalProperties' => false,
        ];
        $list = fn (array $items) => ['type' => 'array', 'items' => $items];

        $word = ['w' => $text, 'p' => $text, 'm' => $text];

        // The AI writes the fields in this order: the plain text comes first,
        // so it thinks about good Chinese before it splits anything.
        return $object([
            'chinese' => $text,
            'english' => $text,
            'lines'   => $list($list($object($word))),
            'learn'   => $list($object($word + ['example' => $list($object($word))])),
        ]);
    }

    /**
     * Does the reader know this word? It must be on their list as it stands.
     * One exception: a number counts when each part does (十二, 第二, 一百).
     */
    public function knows(string $word): bool
    {
        if (isset($this->known[$word])) {
            return true;
        }

        if (! preg_match('/^第?[零一二两三四五六七八九十百千万]+$/u', $word)) {
            return false;
        }

        foreach (mb_str_split($word) as $part) {
            if (! isset($this->known[$part])) {
                return false;
            }
        }

        return true;
    }

    /**
     * Flag the words the reader does not know, for the text page.
     *
     * @param  list<array<string, mixed>>  $definitions  as getDefinitions() gives them
     * @return list<array<string, mixed>>
     */
    public function markNew(array $definitions): array
    {
        return array_map(fn ($word) => [
            'new_character_flag' => $word['entries'] && preg_match(self::HAN, $word['word']) && ! $this->knows($word['word']),
        ] + $word, $definitions);
    }

    /**
     * The reader's own "learning" words. With fewer than two of them, new
     * words from the lowest level they have not finished are added.
     *
     * @param  list<string>  $learning
     * @param  array<int, list<string>>  $byLevel
     * @return list<string>
     */
    private function wordsToLearn(array $learning, array $byLevel): array
    {
        shuffle($learning);
        $words = array_slice($learning, 0, self::LEARN_CHOICES);

        foreach ($byLevel as $level) {
            if (count($words) >= 2) {
                break;
            }

            $new = array_values(array_filter($level, fn ($word) => ! isset($this->known[$word]) && ! in_array($word, $words, true)));
            shuffle($new);
            $words = [...$words, ...array_slice($new, 0, self::LEARN_CHOICES - count($words))];
        }

        return $words;
    }
}
