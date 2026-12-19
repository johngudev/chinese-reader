<?php

use App\Http\Controllers\StoryLibraryController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Storybook Library Routes
|--------------------------------------------------------------------------
| A shared shelf of illustrated stories, open to every signed-in reader.
| The stories are files in config('story-library.path'); there is nothing
| to publish and no story lives in the database.
|
| Pulled in via require from web.php, so these inherit the "web"
| middleware group (session, CSRF). The on/off switch
| (config('story-library.enabled')) lives in the controller's constructor.
*/

Route::middleware('auth')->group(function () {
    Route::get('/storybook/library', [StoryLibraryController::class, 'index'])
        ->name('story-library.index');

    Route::get('/storybook/library/{slug}', [StoryLibraryController::class, 'show'])
        ->where('slug', '[a-z0-9]+(?:-[a-z0-9]+)*')
        ->name('story-library.show');

    Route::get('/storybook/library/{slug}/images/{file}', [StoryLibraryController::class, 'image'])
        ->where('slug', '[a-z0-9]+(?:-[a-z0-9]+)*')
        ->where('file', '[0-9]{2,}\.(?:jpg|jpeg|png|webp)')
        ->name('story-library.image');
});

// The old story generator lived at /storybook. Send that address to the shelf.
Route::redirect('/storybook', '/storybook/library');
