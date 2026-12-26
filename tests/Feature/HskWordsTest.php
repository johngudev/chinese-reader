<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\HskVocabularyService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HskWordsTest extends TestCase
{
    use RefreshDatabase;

    public function test_six_levels_show_each_spelling_once_at_its_first_level(): void
    {
        $response = $this->withoutVite()->actingAs(User::factory()->create())
            ->get('/hsk-words')->assertOk();
        $levels = $response->viewData('levels');
        $this->assertSame(range(1, 6), array_column($levels, 'level'));

        $vocabulary = app(HskVocabularyService::class);
        $seen = [];
        foreach ($levels as $level) {
            $expected = array_diff($vocabulary->wordsForLevel($level['level']), $seen);
            $this->assertSame(array_values($expected), array_column($level['words'], 'word'));
            $seen = array_merge($seen, $expected);
        }
        $this->assertCount(5334, $seen);
    }

    public function test_word_details_cover_the_entire_list(): void
    {
        $words = require resource_path('data/hsk_words.php');
        $examples = require resource_path('data/hsk_examples.php');
        $characters = require resource_path('data/hsk_characters.php');
        $vocabulary = app(HskVocabularyService::class);
        $listed = array_merge(...array_map([$vocabulary, 'wordsForLevel'], range(1, 6)));

        foreach (array_unique($listed) as $word) {
            [$pinyin, $meaning] = $words[$word];
            [$readings, $sentences] = $examples[$word];
            $this->assertNotEmpty($pinyin, $word);
            $this->assertNotEmpty($meaning, $word);
            $this->assertNotEmpty($sentences, $word);
            foreach ($sentences as $sentence) {
                $this->assertCount(3, array_filter($sentence), $word);
            }
            if (mb_strlen($word) > 1) {
                $keys = explode(' ', $readings);
                $this->assertCount(mb_strlen($word), $keys, $word);
                foreach (mb_str_split($word) as $i => $char) {
                    $this->assertNotEmpty($characters[$char][$keys[$i]], $word);
                }
            }
        }
    }

    public function test_popups_include_new_characters_and_multiple_readings(): void
    {
        $this->actingAs(User::factory()->create());
        $this->getJson('/hsk-words/'.rawurlencode('安全带'))->assertOk()->assertJsonPath('characters.2.pinyin', 'dài');
        $this->getJson('/hsk-words/'.rawurlencode('按摩'))->assertOk()->assertJsonPath('characters.1.pinyin', 'mó');
        $this->getJson('/hsk-words/'.rawurlencode('结果'))->assertOk()->assertJsonCount(2, 'examples');
    }

    public function test_advanced_status_changes_preserve_other_levels_and_reject_unlisted_words(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        $user->wordsList()->create(['known_words' => ['爱'], 'learning_words' => []]);
        $this->postJson('/hsk-words', ['changes' => ['安全带' => 'learning', '按摩' => 'known']])
            ->assertNoContent();
        $this->assertSame(['爱' => 'known', '按摩' => 'known', '安全带' => 'learning'],
            $user->fresh()->hskWordStatuses());
        $this->postJson('/hsk-words', ['changes' => ['按摩' => 'unknown']])->assertNoContent();
        $this->assertSame(['爱' => 'known', '安全带' => 'learning'], $user->fresh()->hskWordStatuses());
        $this->postJson('/hsk-words', ['changes' => ['哀求' => 'known']])->assertStatus(422);
    }
}
