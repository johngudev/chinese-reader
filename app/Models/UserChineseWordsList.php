<?php

namespace App\Models;

use App\Services\HskVocabularyService;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;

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
        $list = $user->wordsList;

        if ($list && ! $refresh) {
            return $list;
        }

        $words = self::wordsFromCharacters($user);

        if (! $words) {
            $list?->delete();   // only reached with $refresh

            return null;
        }

        $list ??= $user->wordsList()->make();

        try {
            $list->fill(['known_words' => $words, 'learning_words' => []])->save();
        } catch (QueryException $e) {
            // Another page view made this user's row a moment ago: use that.
            if ($e->getCode() !== '23000') {
                throw $e;
            }
            $list = $user->wordsList()->firstOrFail();
        }

        $user->setRelation('wordsList', $list);

        return $list;
    }

    /**
     * Give words a new status: word => 'known', 'learning' or 'unknown'.
     * Each word leaves the list it was in and joins the right one, so it is
     * never in both. Words that are not mentioned stay as they are.
     *
     * This is the only place that changes a user's words one by one.
     *
     * @param  array<string, string>  $statuses
     */
    public static function saveStatuses(User $user, array $statuses): void
    {
        $list = self::fillFromCharacters($user) ?? $user->wordsList()->make();

        $changed = array_map('strval', array_keys($statuses));

        foreach (['known', 'learning'] as $status) {
            $column = $status.'_words';

            $list->$column = array_merge(
                array_values(array_diff($list->$column ?? [], $changed)),
                array_map('strval', array_keys($statuses, $status, true)),
            );
        }

        $list->save();
        $user->setRelation('wordsList', $list);
    }
}
