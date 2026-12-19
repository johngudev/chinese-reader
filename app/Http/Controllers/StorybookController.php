<?php

namespace App\Http\Controllers;

use App\Http\Requests\GenerateStorybookRequest;
use App\Services\Storybook\ProfileBuilder;
use App\Services\Storybook\StorybookException;
use App\Services\Storybook\StoryGenerator;
use Illuminate\Http\Request;

/**
 * Storybook: a temporary multi-chapter story, generated and read in the
 * open tab. Nothing is saved -- no rows, no session data, no files.
 */
class StorybookController extends Controller
{
    private const NO_STORE = ['Cache-Control' => 'private, no-store'];

    /**
     * Admin-only gate (matches NewspaperArticleController's convention),
     * plus the feature switch in config/storybook.php.
     */
    public function __construct()
    {
        $this->middleware(function ($request, $next) {
            abort_unless(config('storybook.enabled') && $request->user()?->isAdmin(), 403);

            return $next($request);
        });
    }

    /**
     * The create form with an empty reader. No previous story is loaded:
     * there is none to load.
     */
    public function index(Request $request, ProfileBuilder $profiles)
    {
        $profile = $profiles->forUser($request->user());

        return response()
            ->view('storybook.index', [
                'characterCount'  => $profile->characterCount(),
                'wordCount'       => $profile->wordCount(),
                'topicMax'        => (int) config('storybook.topic_max', 160),
                'wordsMax'        => (int) config('storybook.preferred_words_max', 5),
                'deadlineSeconds' => (int) config('storybook.deadline_seconds', 600),
            ])
            ->withHeaders(self::NO_STORE);
    }

    /**
     * Generate one story and return it as JSON in this same request.
     */
    public function generate(GenerateStorybookRequest $request, StoryGenerator $generator)
    {
        // The model can take several minutes (the AI article creator allows
        // the same). Keep PHP's own limit above the client timeout.
        @set_time_limit((int) config('storybook.deadline_seconds', 600) + 60);

        try {
            $story = $generator->generate(
                $request->user(),
                $request->profile(),
                $request->topic(),
                $request->chapterCount(),
                $request->preferredWords()
            );
        } catch (StorybookException $e) {
            $headers = self::NO_STORE;

            if ($e->retryAfter) {
                $headers['Retry-After'] = $e->retryAfter;
            }

            return response()->json([
                'error' => array_filter([
                    'code'    => $e->errorCode,
                    'message' => $e->getMessage(),
                    'detail'  => $e->detail,   // shown to the admin running the pilot
                ]),
            ], $e->status, $headers, JSON_UNESCAPED_UNICODE);
        }

        return response()->json(['story' => $story], 200, self::NO_STORE, JSON_UNESCAPED_UNICODE);
    }
}
