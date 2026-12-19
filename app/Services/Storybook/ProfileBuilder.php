<?php

namespace App\Services\Storybook;

use App\Models\User;
use App\Services\HskVocabularyService;
use Normalizer;

/**
 * Turns the signed-in user's saved characters into their HSK word list.
 *
 * The characters always come from the user's own row
 * ($user->charactersList). A word is eligible only when HSK lists it AND
 * every one of its characters is in the user's list -- knowing 好 and 人
 * does not make 好人 a known word.
 */
final class ProfileBuilder
{
    private HskVocabularyService $hsk;

    public function __construct(HskVocabularyService $hsk)
    {
        $this->hsk = $hsk;
    }

    public function forUser(User $user): Profile
    {
        $saved = $user->charactersList?->characters_list ?? [];

        // Normalise, keep single Han characters only, drop duplicates.
        $characters = [];
        foreach ((array) $saved as $character) {
            if (! is_string($character)) {
                continue;
            }

            $normalised = Normalizer::normalize($character, Normalizer::FORM_C);
            $character  = is_string($normalised) ? $normalised : $character;

            if (preg_match('/^\p{Han}$/u', $character) === 1) {
                $characters[$character] = true;
            }
        }
        $characters = array_map('strval', array_keys($characters));

        // All HSK bands, through 7-9.
        $wordSet = $this->hsk->eligibleWordSet($characters, '7-9');

        return new Profile($characters, $wordSet);
    }
}
