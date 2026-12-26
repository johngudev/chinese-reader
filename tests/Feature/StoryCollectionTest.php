<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\Storybook\Library\StoryValidator;
use Tests\TestCase;

class StoryCollectionTest extends TestCase
{
    private const SHELF = '/storybook/library?collection=practical-chinese-reader';

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        config([
            'story-library.enabled' => true,
            'story-library.path' => base_path('content/stories'),
            'story-library.per_page' => 24,
        ]);
    }

    public function test_lessons_are_in_the_collection_and_off_the_hsk_shelves(): void
    {
        foreach ([3, 4] as $level) {
            $this->get('/storybook/library?hsk='.$level.'&q=Practical+Chinese+Reader')
                ->assertOk()
                ->assertViewHas('cards', [])
                ->assertSee('Textbook collections')
                ->assertSee('Practical Chinese Reader');
        }

        $first = $this->get(self::SHELF)->assertOk()
            ->assertSeeInOrder(['aria-current="page"', '>Practical Chinese Reader</a>'], false);
        $this->assertNotContains(true, array_column($first->viewData('levels'), 'active'));
        $second = $this->get($first->viewData('pager')['next'])->assertOk();
        $cards = array_merge($first->viewData('cards'), $second->viewData('cards'));

        $this->assertSame(
            array_map(fn ($n) => 'Practical Chinese Reader — Lesson '.$n, range(15, 50)),
            array_column($cards, 'english_title')
        );
        foreach ($cards as $card) {
            $this->assertNull($card['hsk_level']);
            $this->assertNotNull($card['cover']['url']);
        }

        $this->get($second->viewData('cards')[0]['href'])->assertOk()
            ->assertViewHas('shelfUrl', url(self::SHELF.'&page=2'));
    }

    public function test_search_and_existing_bookmarks_return_to_the_collection(): void
    {
        $search = self::SHELF.'&q=Lesson+31';
        $response = $this->get($search)->assertOk()
            ->assertSee('name="collection" value="practical-chinese-reader"', false)
            ->assertDontSee('name="hsk"', false);

        $cards = $response->viewData('cards');
        $this->assertCount(1, $cards);
        $this->assertSame('Practical Chinese Reader — Lesson 31', $cards[0]['english_title']);
        $this->get($cards[0]['href'])->assertOk()
            ->assertViewHas('shelfUrl', route('story-library.index', [
                'collection' => 'practical-chinese-reader', 'q' => 'Lesson 31',
            ]));

        $this->get('/storybook/library/2026-12-26-lesson-15?hsk=3')
            ->assertOk()->assertViewHas('shelfUrl', url(self::SHELF));
        $this->get(self::SHELF.'&q=nonexistent')->assertOk()
            ->assertSee('No matches in Practical Chinese Reader');
    }

    public function test_read_lessons_can_be_shown_without_leaving_the_collection(): void
    {
        $user = new class extends User {
            public function isBilled(): bool
            {
                return false;
            }

            public function readStories()
            {
                return collect([['story_slug' => '2026-12-26-lesson-15']]);
            }
        };
        $user->story_hsk_level = 3;
        $unread = $this->actingAs($user)->get(self::SHELF)->assertOk();
        $this->assertSame('Practical Chinese Reader — Lesson 16', $unread->viewData('cards')[0]['english_title']);
        $this->assertSame(1, $unread->viewData('read')['count']);
        $all = $this->get($unread->viewData('read')['url'])->assertOk();
        $this->assertSame('2026-12-26-lesson-15', $all->viewData('cards')[0]['slug']);
        $this->assertTrue($all->viewData('cards')[0]['read']);
        $this->get('/storybook/library')->assertViewHas('shelfLabel', 'HSK 3');
    }

    public function test_collection_lessons_require_a_positive_number_and_no_hsk_level(): void
    {
        $story = json_decode(file_get_contents(base_path('content/stories/2026-12-26-lesson-15/story.json')), true);
        $validator = new StoryValidator();
        $this->assertNotNull($validator->validate(json_encode($story))['story']);

        foreach ([['lesson_number' => 0], ['lesson_number' => '1'], ['collection' => '../'], ['hsk_level' => 3]] as $bad) {
            $this->assertNull($validator->validate(json_encode($bad + $story))['story']);
        }
    }
}
