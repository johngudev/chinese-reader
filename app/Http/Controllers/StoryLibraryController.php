<?php

namespace App\Http\Controllers;

use App\Services\Storybook\Library\LibraryUnavailable;
use App\Services\Storybook\Library\StoryLibrary;
use App\Services\Storybook\Library\StoryPresenter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Normalizer;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Storybook Library: a shared shelf of finished, illustrated stories.
 *
 * Public: anyone can browse and read, signed in or not. Each request
 * reads the story folder as it is right now (see StoryLibrary); nothing
 * is stored per story.
 */
class StoryLibraryController extends Controller
{
    private const NO_STORE = ['Cache-Control' => 'private, no-store'];

    /** HSK levels of the shelf. It always shows one level at a time. */
    private const HSK_LEVELS = [1, 2, 3, 4];

    /** The level the shelf opens with until a reader has chosen one. */
    private const DEFAULT_LEVEL = 1;

    /** Levels shown greyed out as "Coming Soon!". Move one up to open it. */
    private const HSK_COMING_SOON = [5, 6];

    private StoryLibrary $library;

    private StoryPresenter $presenter;

    public function __construct(StoryLibrary $library, StoryPresenter $presenter)
    {
        $this->library   = $library;
        $this->presenter = $presenter;

        // One switch for the routes and the nav links together.
        $this->middleware(function ($request, $next) {
            abort_unless(config('story-library.enabled'), 404);

            return $next($request);
        });
    }

    /**
     * The shelf: the stories of one HSK level, newest first, with search.
     */
    public function index(Request $request)
    {
        try {
            $entries = $this->library->entries();
        } catch (LibraryUnavailable $e) {
            return $this->unavailable($e);
        }

        $filters = ['hsk' => $this->hskLevel($request), 'q' => $this->searchText($request)];

        $matches = array_filter($entries, function (array $entry) use ($filters) {
            if ($entry['hsk_level'] !== $filters['hsk']) {
                return false;
            }

            if ($filters['q'] === '') {
                return true;
            }

            $text = $entry['english_title'].' '
                .implode('', array_column($entry['title'], 'text')).' '
                .$entry['teaser'].' '
                .$entry['search'];

            return mb_stripos($text, $filters['q'], 0, 'UTF-8') !== false;
        });

        // Newest first. The sort is stable, so stories of one date keep slug order.
        uasort($matches, fn (array $a, array $b) => strcmp($b['date'], $a['date']));

        $perPage = max(1, (int) config('story-library.per_page', 24));
        $pages   = max(1, (int) ceil(count($matches) / $perPage));
        $page    = min(max(1, (int) $request->query('page', 1)), $pages);
        $query   = $this->query($filters, $page);

        $cards = [];
        foreach (array_slice($matches, ($page - 1) * $perPage, $perPage, true) as $slug => $entry) {
            $cards[] = $this->presenter->card((string) $slug, $entry, $query);
        }

        return response()
            ->view('story-library.index', [
                'state'   => $entries === [] ? 'empty' : ($matches === [] ? 'no-matches' : 'ok'),
                'cards'   => $cards,
                'totals'  => ['stories' => count($entries), 'chapters' => array_sum(array_column($entries, 'count'))],
                'levels'  => $this->levels($filters),
                'filters' => $filters,
                'pager'   => [
                    'page'     => $page,
                    'pages'    => $pages,
                    'previous' => $page > 1 ? route('story-library.index', $this->query($filters, $page - 1)) : null,
                    'next'     => $page < $pages ? route('story-library.index', $this->query($filters, $page + 1)) : null,
                ],
            ])
            ->withHeaders(self::NO_STORE);
    }

    /**
     * One book, starting at chapter 1. An unknown, invalid or removed
     * story is a 404.
     *
     * Signed-in readers see the words they do not know yet in red with
     * pinyin; visitors get the plain page.
     */
    public function show(Request $request, string $slug)
    {
        $story = $this->library->story($slug);

        abort_if($story === null, 404);

        // Whatever filters the reader came from, so "Stories" returns to them.
        $back = array_filter([
            'hsk'  => $this->hskLevel($request),
            'q'    => $this->searchText($request),
            'page' => ctype_digit((string) $request->query('page')) && (int) $request->query('page') > 1 ? (int) $request->query('page') : null,
        ], fn ($value) => $value !== null && $value !== '');

        $known = $this->knownWords($request);

        return response()
            ->view('story-library.show', [
                'book'     => $this->presenter->book($slug, $story),
                'shelfUrl' => route('story-library.index', $back),
                'known'    => $known,
                // The pinyin a story opens with: the reader's last choice, or on
                // new words. None for a visitor.
                'mode'     => $known === null ? 'none' : ($request->user()->pinyin_mode ?? 'new'),
            ])
            ->withHeaders(self::NO_STORE);
    }

    /**
     * One chapter illustration. Only a picture the story itself names,
     * found inside that story's folder and verified to be a real image,
     * is ever sent.
     */
    public function image(Request $request, string $slug, string $file)
    {
        $story = $this->library->story($slug);

        abort_if($story === null, 404);

        $image = $this->library->image($slug, $story, $file);

        abort_if($image === null, 404);

        $response = new BinaryFileResponse($image['path'], 200, [
            'Content-Type'           => $image['mime'],
            'X-Content-Type-Options' => 'nosniff',
        ], false);

        // The page puts the file's version in the address. When it matches,
        // the browser may keep the picture; a replaced file gets a new address.
        if ($request->query('v') === $image['version']) {
            $response->setPrivate();
            $response->setMaxAge(31536000);
            $response->headers->addCacheControlDirective('immutable');
        } else {
            $response->headers->set('Cache-Control', 'private, no-cache');
        }

        return $response;
    }

    // ───────────────────────── helpers ─────────────────────────

    /**
     * The words the reader knows, as word => true, or null for a visitor.
     * Everything else in a story is new to them: words they are learning,
     * words they have not marked, and words that are not on the HSK list.
     *
     * @return array<string, true>|null
     */
    private function knownWords(Request $request): ?array
    {
        $user = $request->user();

        return $user === null
            ? null
            : array_fill_keys(array_keys($user->hskWordStatuses(), 'known', true), true);
    }

    /**
     * The level in the address, else the one the reader last chose. Neither,
     * or a level that is not open, gives the default.
     */
    private function hskLevel(Request $request): int
    {
        $level = $request->query('hsk') ?? $request->user()?->story_hsk_level;
        $level = is_numeric($level) ? (int) $level : null;

        return in_array($level, self::HSK_LEVELS, true) ? $level : self::DEFAULT_LEVEL;
    }

    /**
     * The row of level links. Each keeps the current search and starts
     * again at page 1. A level without a url is coming soon.
     *
     * @param  array{hsk: int, q: string}  $filters
     * @return list<array{level: int, label: string, url: string|null, active: bool}>
     */
    private function levels(array $filters): array
    {
        $levels = [];

        foreach (self::HSK_LEVELS as $level) {
            $levels[] = [
                'level'  => $level,
                'label'  => 'HSK '.$level,
                'url'    => route('story-library.index', $this->query(['hsk' => $level] + $filters, 1)),
                'active' => $filters['hsk'] === $level,
            ];
        }

        foreach (self::HSK_COMING_SOON as $level) {
            $levels[] = ['level' => $level, 'label' => 'HSK '.$level, 'url' => null, 'active' => false];
        }

        return $levels;
    }

    private function searchText(Request $request): string
    {
        $q = $request->query('q');

        if (! is_string($q)) {
            return '';
        }

        $q          = mb_substr(trim((string) preg_replace('/\s+/u', ' ', $q)), 0, 100, 'UTF-8');
        $normalised = Normalizer::normalize($q, Normalizer::FORM_C);

        return is_string($normalised) ? $normalised : $q;
    }

    /**
     * The shelf's state as query parameters, leaving out the defaults.
     *
     * @param  array{hsk: int, q: string}  $filters
     * @return array<string, scalar>
     */
    private function query(array $filters, int $page): array
    {
        return array_filter([
            'hsk'  => $filters['hsk'],
            'q'    => $filters['q'] !== '' ? $filters['q'] : null,
            'page' => $page > 1 ? $page : null,
        ], fn ($value) => $value !== null);
    }

    /**
     * The folder cannot be listed. Readers get a plain page; the reason
     * goes to the log (at most once every five minutes).
     */
    private function unavailable(LibraryUnavailable $e)
    {
        if (Cache::add('story-library:unavailable-logged', true, 300)) {
            Log::error('Storybook Library is unavailable: '.$e->getMessage());
        }

        return response()
            ->view('story-library.index', [
                'state'   => 'unavailable',
                'cards'   => [],
                'totals'  => ['stories' => 0, 'chapters' => 0],
                'levels'  => [],
                'filters' => ['hsk' => self::DEFAULT_LEVEL, 'q' => ''],
                'pager'   => ['page' => 1, 'pages' => 1, 'previous' => null, 'next' => null],
            ], 503)
            ->withHeaders(self::NO_STORE);
    }
}
