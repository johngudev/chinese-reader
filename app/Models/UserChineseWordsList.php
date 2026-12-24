<?php

namespace App\Models;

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
}
