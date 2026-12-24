<?php

namespace App\Http\Controllers;

use App\Models\ReadStory;
use App\Services\Storybook\Library\StoryLibrary;
use Illuminate\Http\Request;

/**
 * "Mark as read" on a story page, and its Undo. Signed-in readers only.
 */
class ReadStoryController extends Controller
{
    public function store(Request $request, StoryLibrary $library, string $slug)
    {
        abort_if($library->story($slug) === null, 404);

        // Marking a story twice keeps the first row and its date.
        ReadStory::insertOrIgnore([
            'user_id'    => $request->user()->id,
            'story_slug' => $slug,
            'read_at'    => now(),
        ]);

        return response()->noContent();
    }

    public function destroy(Request $request, string $slug)
    {
        $request->user()->readStories()->where('story_slug', $slug)->delete();

        return response()->noContent();
    }
}
