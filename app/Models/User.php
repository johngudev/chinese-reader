<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use App\Models\UserCharactersList;
use App\Models\UserChineseWordsList;
use Laravel\Cashier\Billable;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable, Billable;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'email',
        'country',
        'password',
        'panel_advanced_open',
        'panel_theme',
        'panel_focus_words',
        'pinyin_mode',
        'story_hsk_level',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'panel_advanced_open' => 'boolean',
        'story_hsk_level' => 'integer',
        'trial_ends_at' => 'datetime',   // needed by Cashier's onGenericTrial()
    ];

    /**
     * Get the character list associated with the user.
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasOne
     */
    public function charactersList()
    {
        return $this->hasOne(UserCharactersList::class);
    }

    /**
     * Get the Chinese words list (known and learning words) of the user.
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasOne
     */
    public function wordsList()
    {
        return $this->hasOne(UserChineseWordsList::class);
    }

    /**
     * Get the generated texts associated with the user.
     * 
     * @return \Illuminate\Database\Eloquent\Relations\HasMany
     */
    public function generatedTexts()
    {
        return $this->hasMany(GeneratedText::class);
    }

    /**
     * Get the saved words associated with the user.
     * 
     * @return \Illuminate\Database\Eloquent\Relations\HasMany
     */
    public function savedWords() { return $this->hasMany(SavedWord::class); }

    /**
     * The stories this user has marked as read.
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasMany
     */
    public function readStories()
    {
        return $this->hasMany(ReadStory::class);
    }

    /**
     * This user's HSK words, as word => 'known' or 'learning'. A word that
     * is not in the array is unknown.
     *
     * Read from the user's Chinese words list. A user without one (a new
     * sign-up) gets it here, started from their saved characters.
     *
     * @return array<string, string>
     */
    public function hskWordStatuses(): array
    {
        $list = UserChineseWordsList::fillFromCharacters($this);

        return array_fill_keys($list?->known_words ?? [], 'known')
             + array_fill_keys($list?->learning_words ?? [], 'learning');
    }

    /**
     * Check if the user has an active premium subscription.
     *
     * @return bool
     */
    public function isPremium(): bool
    {
        return $this->isLifetimePro() || $this->isBilled();
    }

    public function isLifetimePro(): bool
    {
        return in_array($this->id, config('app.lifetime_pro_ids', []), true);
    }

    public function isBilled(): bool
    {
        return $this->subscribed('default');
    }

    /**
     * Start the free days of word highlighting and tracking. Happens once,
     * when the reader first opens a story or the HSK Words page. Call it
     * before checking onGenericTrial(), which is false without a date.
     */
    public function startTrial(): void
    {
        if ($this->trial_ends_at || $this->isPremium()) {
            return;
        }

        $this->forceFill(['trial_ends_at' => now()->addDays(config('app.word_trial_days'))])->save();
    }

    /**
     * Whether the user may author newspaper articles (admin gate).
     *
     * @return bool
     */
    public function isAdmin(): bool
    {
        return in_array($this->id, config('app.admin_ids', []), true);
    }

}
