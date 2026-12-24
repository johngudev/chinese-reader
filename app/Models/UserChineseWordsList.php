<?php

namespace App\Models;

use App\Services\HskVocabularyService;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * One user's Chinese words: one row per user, with a plain list of words in
 * each column. A word is in one list at most; a word in neither is unknown.
 */
class UserChineseWordsList extends Model
{
    use HasFactory;

    protected $table = 'user_chinese_words_lists';
    protected $fillable = ['user_id', 'known_words', 'learning_words'];
    protected $casts = ['known_words' => 'array', 'learning_words' => 'array'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * The HSK words (all levels) a user can write with their saved
     * characters. A word counts when every character in it is on the list.
     *
     * @return list<string>
     */
    public static function wordsFromCharacters(User $user): array
    {
        return app(HskVocabularyService::class)
            ->eligibleWords($user->charactersList?->characters_list ?? []);
    }

    /**
     * Start a user's words list from their saved characters. This happens
     * once: a user who already has a list keeps it as it is. A user whose
     * characters make no words gets no row, so it can be tried again later.
     *
     * $refresh starts the list over, and loses every change the user made.
     */
    public static function fillFromCharacters(User $user, bool $refresh = false): ?self
    {
        $list = $user->wordsList()->first();

        if ($list && ! $refresh) {
            return $list;
        }

        $words = self::wordsFromCharacters($user);

        if (! $words) {
            $list?->delete();   // only reached with $refresh

            return null;
        }

        return $user->wordsList()->updateOrCreate([], [
            'known_words'    => $words,
            'learning_words' => [],
        ]);
    }
}
