<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * A story a user has marked as read. Stories are files, so the row holds the
 * story's slug (its folder name). Marking it unread deletes the row.
 */
class ReadStory extends Model
{
    public $timestamps = false;

    protected $fillable = ['user_id', 'story_slug', 'read_at'];
    protected $casts = ['read_at' => 'datetime'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
