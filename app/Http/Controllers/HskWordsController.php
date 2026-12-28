<?php

namespace App\Http\Controllers;

use App\Models\UserChineseWordsList;
use App\Services\HskVocabularyService;
use Illuminate\Http\Request;

/**
 * The reader's HSK words page: every HSK 3.0 word in levels 1-6, each one
 * known, learning or unknown.
 */
class HskWordsController extends Controller
{
    /** The levels on the page, independent of the story library. */
    private const LEVELS = [1, 2, 3, 4, 5, 6];

    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index(HskVocabularyService $hsk)
    {
        $user = auth()->user();
        $user->startTrial();

        // onGenericTrial() is from Laravel Cashier (the Billable trait on User):
        // true while trial_ends_at is in the future.
        if (! $user->isPremium() && ! $user->onGenericTrial()) {
            return redirect()->route('premium');
        }

        $statuses = $user->hskWordStatuses();
        $details  = require resource_path('data/hsk_words.php');   // word => [pinyin, English]

        $levels = [];
        $listed = [];

        foreach (self::LEVELS as $level) {
            $words = [];

            foreach ($hsk->wordsForLevel($level) as $word) {
                // A few words are listed again at a higher level with another
                // reading (长, 还). One tile each, at the lowest level.
                if (isset($listed[$word])) {
                    continue;
                }
                $listed[$word] = true;

                [$pinyin, $english] = $details[$word] ?? ['', ''];

                $words[] = [
                    'word'    => $word,
                    'pinyin'  => $pinyin,
                    'english' => $english,
                    'status'  => $statuses[$word] ?? 'unknown',
                ];
            }

            $levels[] = ['level' => $level, 'words' => $words];
        }

        return view('hsk-words', [
            'levels'   => $levels,
            // Left of the free trial; null for Premium.
            'daysLeft' => $user->isPremium() ? null : (int) ceil(now()->diffInSeconds($user->trial_ends_at) / 86400),
        ]);
    }

    /**
     * Save new statuses. The page sends only what changed, one word or many:
     *
     *     {"changes": {"办法": "known", "安静": "unknown"}}
     *
     * Any word is accepted, not only HSK words: the popup in a story saves
     * here too (每天, 直升机). A word that is not in LEVELS is kept in the
     * reader's list but has no tile on the page.
     */
    public function update(Request $request)
    {
        // The same rule as index() and StoryLibraryController::knownWords().
        $user = $request->user();
        abort_unless($user->isPremium() || $user->onGenericTrial(), 403);

        $changes = $request->validate([
            'changes'   => 'required|array',
            'changes.*' => 'required|in:known,learning,unknown',
        ])['changes'];

        UserChineseWordsList::saveStatuses($user, $changes);

        return response()->noContent();
    }

    /**
     * What the word popup shows beyond the tile, as JSON: example sentences
     * and the meaning of each character. Loaded when a word is opened, so
     * the page itself stays small.
     */
    public function show(string $word)
    {
        $entry = (require resource_path('data/hsk_examples.php'))[$word] ?? null;
        abort_if($entry === null, 404);

        [$readings, $examples] = $entry;

        // One-character words have no readings: the word's own meaning is
        // already at the top of the popup.
        $characters = [];
        if ($readings !== '') {
            $meanings = require resource_path('data/hsk_characters.php');
            $readings = explode(' ', $readings);

            foreach (mb_str_split($word) as $i => $character) {
                // Keyed, so a repeated character (爸爸) is listed once.
                $characters[$character . $readings[$i]] = [
                    'character' => $character,
                    'pinyin'    => $readings[$i],
                    'meaning'   => $meanings[$character][$readings[$i]] ?? '',
                ];
            }
        } else {
            $characters[] = ['character' => $word, 'pinyin' => '', 'meaning' => ''];
        }

        return response()->json([
            'examples'   => array_map(fn ($e) => ['chinese' => $e[0], 'pinyin' => $e[1], 'english' => $e[2]], $examples),
            'characters' => array_values($characters),
        ]);
    }
}
