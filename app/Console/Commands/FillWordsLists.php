<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Models\UserChineseWordsList;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Starts every user's Chinese words list from their saved characters.
 * Safe to stop and to run again: users who already have a list are left
 * alone, and each group of 100 users is saved as it is finished.
 */
class FillWordsLists extends Command
{
    protected $signature = 'words:fill
        {--user= : Only this user id}
        {--dry-run : Show what would happen and save nothing}
        {--refresh : Start over for users who already have a list. Their own changes are lost}';

    protected $description = 'Fill user_chinese_words_lists from the characters each user saved';

    public function handle(): int
    {
        $dryRun  = (bool) $this->option('dry-run');
        $refresh = (bool) $this->option('refresh');

        $users = User::query();

        if ($this->option('user') !== null) {
            $users->whereKey($this->option('user'));

            if (! $users->exists()) {
                $this->error("No user with id {$this->option('user')}.");
                return self::FAILURE;
            }
        }

        if ($refresh && ! $dryRun && ! $this->confirm('--refresh replaces existing words lists. Changes users made to their words are lost. Continue?')) {
            $this->info('Nothing was changed.');
            return self::SUCCESS;
        }

        $filled = $kept = $empty = 0;

        // One line per user when looking closely (--user or -v), else a bar.
        $lines = $this->option('user') !== null || $this->output->isVerbose();
        $bar   = $lines ? null : $this->output->createProgressBar($users->count());

        // One save to disk per group instead of one per user: much faster.
        $fillGroup = function ($group) use ($dryRun, $refresh, $lines, $bar, &$filled, &$kept, &$empty) {
            foreach ($group as $user) {
                $bar?->advance();

                if ($user->wordsList && ! $refresh) {
                    $kept++;
                    continue;
                }

                $words = $dryRun
                    ? UserChineseWordsList::wordsFromCharacters($user)
                    : (UserChineseWordsList::fillFromCharacters($user, $refresh)?->known_words ?? []);

                if (! $words) {
                    $empty++;
                    continue;
                }

                $filled++;

                if ($lines) {
                    $characters = count($user->charactersList?->characters_list ?? []);
                    $this->line("User {$user->id}: {$characters} characters -> ".count($words).' known words');
                }
            }
        };

        $users->with(['charactersList', 'wordsList'])
            ->chunkById(100, fn ($group) => DB::transaction(fn () => $fillGroup($group)));

        $bar?->finish();
        $this->newLine(2);
        $this->info($dryRun ? 'Dry run: nothing was saved.' : 'Done.');
        $this->table(['Users', ''], [
            [$dryRun ? 'Would be filled' : 'Filled', $filled],
            ['Already had a list, left alone', $kept],
            ['No saved characters that make a word', $empty],
        ]);

        return self::SUCCESS;
    }
}
