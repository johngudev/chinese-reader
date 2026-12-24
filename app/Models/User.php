<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use App\Models\UserCharactersList;
use App\Models\UserChineseWordsList;
use App\Services\HskVocabularyService;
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
     * This user's HSK words, as word => 'known' or 'learning'. A word that
     * is not in the array is unknown.
     *
     * For now this is worked out from the saved characters: an HSK word is
     * known when every character in it is on the user's list. Later it will
     * read the user's own HSK words from the database instead.
     *
     * @return array<string, string>
     */
    public function hskWordStatuses(): array
    {
        $characters = $this->charactersList?->characters_list ?? [];
        $known      = app(HskVocabularyService::class)->eligibleWords($characters);

        return array_fill_keys($known, 'known');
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
     * Whether the user may author newspaper articles (admin gate).
     *
     * @return bool
     */
    public function isAdmin(): bool
    {
        return in_array($this->id, config('app.admin_ids', []), true);
    }

}
