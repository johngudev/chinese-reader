<?php

use App\Http\Controllers\NewsArticleController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| News Routes
|--------------------------------------------------------------------------
| Short, illustrated news articles in simple Chinese. Public: no sign-in
| is needed for the shelf, an article or its pictures, and search engines
| may index them. The articles are files in config('news-articles.path');
| there is nothing to publish and no article lives in the database.
|
| News is its own feature, apart from the Storybook Library
| (story-library.php) and from the older database articles at /articles
| (app.php).
|
| Pulled in via require from web.php, so these inherit the "web"
| middleware group (session, CSRF). The on/off switch
| (config('news-articles.enabled')) lives in the controller's constructor.
*/

Route::redirect('/news-articles', '/news-articles/library');

Route::get('/news-articles/library', [NewsArticleController::class, 'index'])
    ->name('news-articles.index');

Route::get('/news-articles/library/{slug}', [NewsArticleController::class, 'show'])
    ->where('slug', '[a-z0-9]+(?:-[a-z0-9]+)*')
    ->name('news-articles.show');

Route::get('/news-articles/library/{slug}/images/{file}', [NewsArticleController::class, 'image'])
    ->where('slug', '[a-z0-9]+(?:-[a-z0-9]+)*')
    ->where('file', '[0-9]{2,}\.(?:jpg|jpeg|png|webp)')
    ->name('news-articles.image');
