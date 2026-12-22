<?php

namespace App\Http\Controllers;

use App\Services\NewsArticles\Library\ArticleLibrary;
use App\Services\NewsArticles\Library\ArticlePresenter;
use App\Services\NewsArticles\Library\LibraryUnavailable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Normalizer;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * News: short, illustrated news articles in simple Chinese.
 *
 * Public: anyone can browse and read, signed in or not. Each request
 * reads the article folder as it is right now (see ArticleLibrary);
 * nothing is stored per article.
 *
 * News is a feature of its own. It began as a copy of the Storybook
 * Library and uses none of its classes, views, routes or settings.
 * (The database-backed pages at /articles are a third, older thing:
 * NewspaperArticleController.)
 */
class NewsArticleController extends Controller
{
    private const NO_STORE = ['Cache-Control' => 'private, no-store'];

    /** HSK levels the shelf can be narrowed to. */
    private const HSK_LEVELS = [1, 2, 3, 4];

    /** Levels shown greyed out as "Coming Soon!". Move one up to open it. */
    private const HSK_COMING_SOON = [5, 6];

    private ArticleLibrary $library;

    private ArticlePresenter $presenter;

    public function __construct(ArticleLibrary $library, ArticlePresenter $presenter)
    {
        $this->library   = $library;
        $this->presenter = $presenter;

        // One switch for the routes and the nav links together.
        $this->middleware(function ($request, $next) {
            abort_unless(config('news-articles.enabled'), 404);

            return $next($request);
        });
    }

    /**
     * The shelf: every valid article in the folder, newest first, with
     * search. Its first page is the day's front page. (A chapter-count
     * filter is kept for the occasional longer article; the page only
     * offers it when one exists.)
     */
    public function index(Request $request)
    {
        try {
            $entries = $this->library->entries();
        } catch (LibraryUnavailable $e) {
            return $this->unavailable($e);
        }

        $filters = $this->filters($request, $entries);

        $matches = array_filter($entries, function (array $entry) use ($filters) {
            if ($filters['hsk'] !== null && $entry['hsk_level'] !== $filters['hsk']) {
                return false;
            }

            if ($filters['length'] !== null && $entry['count'] !== $filters['length']) {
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

        // Newest first. The sort is stable, so articles of one date keep slug order.
        uasort($matches, fn (array $a, array $b) => strcmp($b['date'], $a['date']));

        $perPage = max(1, (int) config('news-articles.per_page', 24));
        $pages   = max(1, (int) ceil(count($matches) / $perPage));
        $page    = min(max(1, (int) $request->query('page', 1)), $pages);
        $query   = $this->query($filters, $page);

        $cards = [];
        foreach (array_slice($matches, ($page - 1) * $perPage, $perPage, true) as $slug => $entry) {
            $cards[] = $this->presenter->card((string) $slug, $entry, $query);
        }

        $lengths = array_values(array_unique(array_column($entries, 'count')));
        sort($lengths, SORT_NUMERIC);

        return response()
            ->view('news-articles.index', [
                'state'   => $entries === [] ? 'empty' : ($matches === [] ? 'no-matches' : 'ok'),
                'cards'   => $cards,
                'total'   => count($entries),
                'levels'  => $this->levels($filters),
                'lengths' => $lengths,
                'filters' => $filters,
                'pager'   => [
                    'page'     => $page,
                    'pages'    => $pages,
                    'previous' => $page > 1 ? route('news-articles.index', $this->query($filters, $page - 1)) : null,
                    'next'     => $page < $pages ? route('news-articles.index', $this->query($filters, $page + 1)) : null,
                ],
            ])
            ->withHeaders(self::NO_STORE);
    }

    /**
     * One article. An unknown, invalid or removed article is a 404.
     */
    public function show(Request $request, string $slug)
    {
        $article = $this->library->article($slug);

        abort_if($article === null, 404);

        // Whatever filters the reader came from, so "All articles" returns to them.
        $back = array_filter([
            'hsk'    => $this->hskLevel($request),
            'q'      => $this->searchText($request),
            'length' => ctype_digit((string) $request->query('length')) ? (int) $request->query('length') : null,
            'page'   => ctype_digit((string) $request->query('page')) && (int) $request->query('page') > 1 ? (int) $request->query('page') : null,
        ], fn ($value) => $value !== null && $value !== '');

        return response()
            ->view('news-articles.show', [
                'article'  => $this->presenter->article($slug, $article),
                'shelfUrl' => route('news-articles.index', $back),
                // Everyone reads the same neutral page.
                'modes'    => ['none' => 'Hidden', 'all' => 'All words'],
                'mode'     => 'none',
            ])
            ->withHeaders(self::NO_STORE);
    }

    /**
     * One illustration. Only a picture the article itself names, found
     * inside that article's folder and verified to be a real image, is
     * ever sent.
     */
    public function image(Request $request, string $slug, string $file)
    {
        $article = $this->library->article($slug);

        abort_if($article === null, 404);

        $image = $this->library->image($slug, $article, $file);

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
     * @param  array<string, array<string, mixed>>  $entries
     * @return array{hsk: int|null, q: string, length: int|null}
     */
    private function filters(Request $request, array $entries): array
    {
        $length = $request->query('length');
        $length = ctype_digit((string) $length) ? (int) $length : null;

        if ($length !== null && ! in_array($length, array_column($entries, 'count'), true)) {
            $length = null;   // not a chapter count any article has
        }

        return ['hsk' => $this->hskLevel($request), 'q' => $this->searchText($request), 'length' => $length];
    }

    /** The level asked for, or null for all of them (also for a level that is not open). */
    private function hskLevel(Request $request): ?int
    {
        $level = $request->query('hsk');
        $level = is_string($level) && ctype_digit($level) ? (int) $level : null;

        return in_array($level, self::HSK_LEVELS, true) ? $level : null;
    }

    /**
     * The row of level links. Each keeps the current search and length and
     * starts again at page 1. A level without a url is coming soon.
     *
     * @param  array{hsk: int|null, q: string, length: int|null}  $filters
     * @return list<array{label: string, url: string|null, active: bool}>
     */
    private function levels(array $filters): array
    {
        $levels = [];

        foreach (array_merge([null], self::HSK_LEVELS) as $level) {
            $levels[] = [
                'label'  => $level === null ? 'All' : 'HSK '.$level,
                'url'    => route('news-articles.index', $this->query(['hsk' => $level] + $filters, 1)),
                'active' => $filters['hsk'] === $level,
            ];
        }

        foreach (self::HSK_COMING_SOON as $level) {
            $levels[] = ['label' => 'HSK '.$level, 'url' => null, 'active' => false];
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
     * @param  array{hsk: int|null, q: string, length: int|null}  $filters
     * @return array<string, scalar>
     */
    private function query(array $filters, int $page): array
    {
        return array_filter([
            'hsk'    => $filters['hsk'],
            'q'      => $filters['q'] !== '' ? $filters['q'] : null,
            'length' => $filters['length'],
            'page'   => $page > 1 ? $page : null,
        ], fn ($value) => $value !== null);
    }

    /**
     * The folder cannot be listed. Readers get a plain page; the reason
     * goes to the log (at most once every five minutes).
     */
    private function unavailable(LibraryUnavailable $e)
    {
        if (Cache::add('news-articles:unavailable-logged', true, 300)) {
            Log::error('News is unavailable: '.$e->getMessage());
        }

        return response()
            ->view('news-articles.index', [
                'state'   => 'unavailable',
                'cards'   => [],
                'total'   => 0,
                'levels'  => [],
                'lengths' => [],
                'filters' => ['hsk' => null, 'q' => '', 'length' => null],
                'pager'   => ['page' => 1, 'pages' => 1, 'previous' => null, 'next' => null],
            ], 503)
            ->withHeaders(self::NO_STORE);
    }
}
