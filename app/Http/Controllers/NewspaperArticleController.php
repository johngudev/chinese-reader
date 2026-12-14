<?php

namespace App\Http\Controllers;

use App\Models\NewspaperArticle;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class NewspaperArticleController extends Controller
{
    /**
     * Admin-only gate (matches the app's existing convention). Applied to
     * the create/store/edit/update/destroy and AI creator actions only.
     */
    public function __construct()
    {
        $this->middleware(function ($request, $next) {
            abort_unless(auth()->user()?->isAdmin(), 403);
            return $next($request);
        })->only(['create', 'store', 'edit', 'update', 'destroy', 'aiCreate', 'aiGenerate']);
    }

    /**
     * PUBLIC: list of published articles; admins also see drafts. Optional ?hsk= filter.
     */
    public function index(Request $request)
    {
        $hsk     = $request->integer('hsk') ?: null;
        $isAdmin = (bool) $request->user()?->isAdmin();

        // Same order as the published() scope. Admins also see drafts (the view shows a Draft badge).
        $articles = NewspaperArticle::query()
            ->when(! $isAdmin, fn ($q) => $q->where('is_published', true))
            ->when($hsk, fn ($q) => $q->where('hsk_level', $hsk))
            ->orderByDesc('publication_date')
            ->orderByDesc('id')
            ->get();

        return view('articles.index', [
            'articles' => $articles,
            'hsk'      => $hsk,
        ]);
    }

    /**
     * PUBLIC: read one article. Guests and free users included.
     * Drafts are only viewable by the admin.
     */
    public function show(NewspaperArticle $newspaperArticle)
    {
        abort_unless($newspaperArticle->is_published || auth()->user()?->isAdmin(), 404);

        return view('articles.show', ['article' => $newspaperArticle]);
    }

    /**
     * ADMIN: new-article form.
     */
    public function create()
    {
        return view('articles.create', ['article' => new NewspaperArticle()]);
    }

    /**
     * ADMIN: persist a new article.
     */
    public function store(Request $request)
    {
        $data = $this->validated($request);

        $data['slug'] = NewspaperArticle::uniqueSlug($data['slug'] ?: $data['title']);

        $article = NewspaperArticle::create($data);

        return redirect()
            ->route('articles.show', $article)
            ->with('status', 'Article created.');
    }

    /**
     * ADMIN: edit form.
     */
    public function edit(NewspaperArticle $newspaperArticle)
    {
        return view('articles.edit', ['article' => $newspaperArticle]);
    }

    /**
     * ADMIN: update an article.
     */
    public function update(Request $request, NewspaperArticle $newspaperArticle)
    {
        $data = $this->validated($request);

        $data['slug'] = NewspaperArticle::uniqueSlug(
            $data['slug'] ?: $data['title'],
            $newspaperArticle->id
        );

        $newspaperArticle->update($data);

        return redirect()
            ->route('articles.show', $newspaperArticle)
            ->with('status', 'Article updated.');
    }

    /**
     * ADMIN: delete an article.
     */
    public function destroy(NewspaperArticle $newspaperArticle)
    {
        $newspaperArticle->delete();

        return redirect()
            ->route('articles.index')
            ->with('status', 'Article deleted.');
    }

    /**
     * ADMIN: AI creator form (title, HSK level, English text).
     */
    public function aiCreate()
    {
        return view('articles.ai-create');
    }

    /**
     * ADMIN: send the English text to Claude, parse the reply, save the article.
     * Nothing is saved unless both the Chinese article and its breakdown parse.
     */
    public function aiGenerate(Request $request)
    {
        $data = $request->validate([
            'title'     => ['required', 'string', 'max:255'],
            'hsk_level' => ['required', 'integer', 'between:1,9'],
            'english'   => ['required', 'string', 'max:30000'],
        ]);

        set_time_limit(660);   // the request below can take several minutes

        try {
            $response = Http::withHeaders([
                    'x-api-key'         => env('X_API_KEY'),
                    'anthropic-version' => '2023-06-01',
                    'content-type'      => 'application/json',
                ])
                ->timeout(600)
                ->post('https://api.anthropic.com/v1/messages', [
                    'model'      => config('anthropic.article_model'),
                    'max_tokens' => 20000,
                    'messages'   => [
                        ['role' => 'user', 'content' => $this->aiPrompt($data['english'], (int) $data['hsk_level'])],
                    ],
                ]);
        } catch (\Throwable $e) {
            return back()->withInput()->withErrors(['english' => 'The request to Claude failed: ' . $e->getMessage()]);
        }

        if ($response->failed()) {
            return back()->withInput()->withErrors([
                'english' => 'Claude API ' . $response->status() . ': ' . ($response->json('error.message') ?? 'request failed'),
            ]);
        }

        if ($response->json('stop_reason') !== 'end_turn') {
            return back()->withInput()->withErrors([
                'english' => 'Claude stopped early (' . $response->json('stop_reason') . '). Nothing was saved.',
            ]);
        }

        // The reply can open with thinking blocks, so collect the text blocks by type.
        $text = collect($response->json('content', []))
            ->where('type', 'text')
            ->pluck('text')
            ->implode('');

        // Chinese article, then <hr>, then the word breakdown.
        $parts       = preg_split('/<hr\s*\/?>/i', $text, 2);
        $body        = trim($parts[0] ?? '');
        $definitions = $this->parseDefinitions(trim($parts[1] ?? ''));

        if ($body === '' || empty($definitions)) {
            return back()->withInput()->withErrors([
                'english' => 'Could not parse the reply: expected the Chinese article, then <hr>, then the breakdown. Nothing was saved.',
            ]);
        }

        // The slug is built from the English title; uniqueSlug() adds -2, -3 ... on a clash.
        $article = NewspaperArticle::create([
            'title'            => $data['title'],
            'slug'             => NewspaperArticle::uniqueSlug($data['title']),
            'body'             => $body,
            'english'          => $data['english'],
            'definitions'      => $definitions,
            'hsk_level'        => (int) $data['hsk_level'],
            'publication_date' => now('America/Chicago')->toDateString(),   // the app runs in UTC
            'is_published'     => true,
        ]);

        return redirect()
            ->route('articles.show', $article)
            ->with('status', 'AI article created and published.');
    }

    /**
     * The full instruction sent to Claude for one article.
     */
    protected function aiPrompt(string $english, int $hskLevel): string
    {
        return <<<PROMPT
        Rewrite the article below in simple language at HSK level {$hskLevel}, and give it to me in Chinese (Simplified characters). Keep the facts, and use short sentences and words that a learner at HSK {$hskLevel} can read. Write the names of people, companies and brands in English.

        Then write <hr> on a line of its own. After the <hr>, break the Chinese article down into individual words, one per line, in this format:

        今天 | jīn tiān | today
        北京 | Běi jīng | Beijing
        的 | de | (possessive particle)
        天气 | tiān qì | weather
        很 | hěn | very
        好 | hǎo | good
        。

        Tesla

        Rules for the breakdown:
        - Cover every word and punctuation mark of the Chinese article, in order, so that the lines put back together give the article exactly.
        - A Chinese word: the word, then its pinyin with tone marks, then a short English meaning that fits this sentence, separated by " | ".
        - A punctuation mark, a number or an English name goes on a line of its own with no pinyin and no meaning. An English name of several words stays together on one line (Tim Cook).

        Output only the Chinese article, the <hr> and the breakdown. Do not add a title, an English translation, comments or code fences.

        Article:
        {$english}
        PROMPT;
    }

    /**
     * Shared validation. The definitions textarea has one token per line in
     * the format:  word | pinyin | definition
     * Pinyin and definition are optional — punctuation and English words can
     * be just the bare word. Each line is parsed into the token format the
     * reading component consumes:
     *   [{word, entries:[{pinyin, pinyin_numeric, english}]}, ...]
     * Lines with no pinyin/definition get an empty entries array. No matching
     * against the body, and CEDICT is never consulted.
     */
    protected function validated(Request $request): array
    {
        $data = $request->validate([
            'title'            => ['required', 'string', 'max:255'],
            'slug'             => ['nullable', 'string', 'max:255'],
            'summary'          => ['nullable', 'string'],
            'body'             => ['required', 'string'],
            'english'          => ['nullable', 'string'],
            'definitions_text' => ['nullable', 'string'],
            'hsk_level'        => ['nullable', 'integer', 'between:1,9'],
            'publication_date' => ['nullable', 'date'],
            'is_published'     => ['nullable', 'boolean'],
        ]);

        return [
            'title'            => $data['title'],
            'slug'             => $data['slug'] ?? '',
            'summary'          => $data['summary'] ?? null,
            'body'             => $data['body'],
            'english'          => $data['english'] ?? null,
            'hsk_level'        => $data['hsk_level'] ?? null,
            'publication_date' => $data['publication_date'] ?? null,
            'is_published'     => $request->boolean('is_published'),
            'definitions'      => $this->parseDefinitions($data['definitions_text'] ?? null),
        ];
    }

    /**
     * Parse the pipe-delimited definitions textarea into the token array.
     * One token per line:  word | pinyin | definition
     * Whitespace around each field is trimmed. A line with only a word (no
     * pinyin/definition) becomes a token with an empty entries array.
     */
    protected function parseDefinitions(?string $text): ?array
    {
        if ($text === null || trim($text) === '') {
            return null;
        }

        $tokens = [];
        foreach (preg_split('/\r\n|\r|\n/', $text) as $line) {
            if (trim($line) === '') {
                continue; // skip blank lines
            }

            // Split into at most 3 fields so a definition may itself contain "|".
            $parts   = explode('|', $line, 3);
            $word    = trim($parts[0]);
            if ($word === '') {
                continue;
            }
            $pinyin  = isset($parts[1]) ? trim($parts[1]) : '';
            $english = isset($parts[2]) ? trim($parts[2]) : '';

            $entries = ($pinyin === '' && $english === '')
                ? []
                : [[
                    'pinyin'         => $pinyin,
                    'pinyin_numeric' => '',
                    'english'        => $english,
                ]];

            $tokens[] = ['word' => $word, 'entries' => $entries];
        }

        return $tokens ?: null;
    }
}
