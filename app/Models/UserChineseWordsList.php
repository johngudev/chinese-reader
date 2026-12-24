<?php

namespace App\Models;

use App\Services\HskVocabularyService;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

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
        $list = DB::transaction(function () use ($user, $statuses) {
            // Both JSON arrays belong to one row. Read it under lock so a
            // second request for this user merges into the first one's edits.
            // $user->wordsList (the cached relation) could already be stale.
            $list = $user->wordsList()->lockForUpdate()->first();

            if (! $list) {
                // A first edit is allowed even without any saved characters.
                // Seed once, then apply the reader's explicit choices below.
                try {
                    $list = $user->wordsList()->create([
                        'known_words' => self::wordsFromCharacters($user),
                        'learning_words' => [],
                    ]);
                } catch (QueryException $e) {
                    // Another request may have created the unique user_id
                    // while we were starting. Lock its row and keep its edits.
                    if ($e->getCode() !== '23000') {
                        throw $e;
                    }
                    $list = $user->wordsList()->lockForUpdate()->first() ?? throw $e;
                }
            }

            // Remove each changed word from both lists before adding it to
            // its destination. An unknown word stays out of both lists.
            $changed = array_map('strval', array_keys($statuses));

            foreach (['known', 'learning'] as $status) {
                $column = $status.'_words';

                $list->$column = array_merge(
                    array_values(array_diff($list->$column ?? [], $changed)),
                    array_map('strval', array_keys($statuses, $status, true)),
                );
            }

            $list->save();

            return $list;
        }, 3); // Retry a deadlock, e.g. two simultaneous first saves.

        // Only cache the result once the transaction has succeeded.
        $user->setRelation('wordsList', $list);
    }
}
