<?php

namespace App\Http\Requests;

use App\Services\Storybook\Profile;
use App\Services\Storybook\ProfileBuilder;
use Illuminate\Foundation\Http\FormRequest;
use Normalizer;

/**
 * The browser sends exactly three things: topic, chapter_count and
 * preferred_words. The learner's HSK list is never accepted from the
 * browser -- it is rebuilt here from the signed-in user's saved characters.
 */
class GenerateStorybookRequest extends FormRequest
{
    private const ALLOWED_FIELDS = ['topic', 'chapter_count', 'preferred_words'];

    private ?Profile $profile = null;

    public function authorize(): bool
    {
        // The auth middleware and the controller's admin gate decide access.
        return true;
    }

    /** The signed-in user's vocabulary, built once per request. */
    public function profile(): Profile
    {
        return $this->profile ??= app(ProfileBuilder::class)->forUser($this->user());
    }

    protected function prepareForValidation(): void
    {
        $merge = [];

        // Single line, collapsed whitespace (same treatment as /generate).
        $topic = $this->input('topic');
        if (is_string($topic)) {
            $topic          = trim((string) preg_replace('/\s+/u', ' ', $topic));
            $merge['topic'] = $topic === '' ? null : $topic;
        }

        $words = $this->input('preferred_words');
        if (is_array($words)) {
            $merge['preferred_words'] = array_values(array_map(function ($word) {
                if (! is_string($word)) {
                    return $word;
                }

                $normalised = Normalizer::normalize(trim($word), Normalizer::FORM_C);

                return is_string($normalised) ? $normalised : trim($word);
            }, $words));
        }

        if ($merge !== []) {
            $this->merge($merge);
        }
    }

    public function rules(): array
    {
        return [
            'topic'             => ['nullable', 'string', 'max:'.(int) config('storybook.topic_max', 160)],
            'chapter_count'     => ['required', 'integer', 'in:1,3'],
            'preferred_words'   => ['nullable', 'array', 'max:'.(int) config('storybook.preferred_words_max', 5)],
            'preferred_words.*' => ['bail', 'required', 'string', 'max:32', 'distinct', function ($attribute, $value, $fail) {
                // Practice words must already be words this learner can read.
                if (! $this->profile()->has($value)) {
                    $fail('“'.$value.'” is not in your HSK word list.');
                }
            }],
        ];
    }

    public function messages(): array
    {
        return [
            'topic.max'                  => 'Keep the story idea to :max characters.',
            'chapter_count.required'     => 'Choose three chapters or a short read.',
            'chapter_count.in'           => 'Choose three chapters or a short read.',
            'preferred_words.max'        => 'Choose at most :max practice words.',
            'preferred_words.*.distinct' => 'Each practice word can only be added once.',
            'preferred_words.*.string'   => 'Practice words must be text.',
            'preferred_words.*.max'      => 'That practice word is too long.',
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            // Anything else (user ids, model names, word lists, colour flags) is refused.
            $unexpected = array_diff(array_keys($this->all()), self::ALLOWED_FIELDS);

            if ($unexpected !== []) {
                $validator->errors()->add('request', 'Unexpected field: '.implode(', ', array_map('strval', $unexpected)).'.');
            }

            if ($this->profile()->isEmpty()) {
                $validator->errors()->add('profile', 'Add the characters you know first — then we can write you a story.');
            }
        });
    }

    public function topic(): ?string
    {
        $topic = $this->validated()['topic'] ?? null;

        return is_string($topic) && $topic !== '' ? $topic : null;
    }

    public function chapterCount(): int
    {
        return (int) $this->validated()['chapter_count'];
    }

    /** @return list<string> */
    public function preferredWords(): array
    {
        return array_values((array) ($this->validated()['preferred_words'] ?? []));
    }
}
