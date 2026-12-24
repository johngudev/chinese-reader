<?php

use App\Http\Controllers\ReadStoryController;
use App\Http\Controllers\StoryLibraryController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Storybook Library Routes
|--------------------------------------------------------------------------
| A shared shelf of illustrated stories. Public: no sign-in is needed for
| the shelf, a story or its pictures, and search engines may index them.
| The stories are files in config('story-library.path'); there is nothing
| to publish and no story lives in the database. The database only holds
| which stories a signed-in reader has marked as read (read_stories).
|
| Pulled in via require from web.php, so these inherit the "web"
| middleware group (session, CSRF). The on/off switch
| (config('story-library.enabled')) lives in the controller's constructor.
*/

Route::get('/storybook/library', [StoryLibraryController::class, 'index'])
    ->name('story-library.index');

Route::get('/storybook/library/{slug}', [StoryLibraryController::class, 'show'])
    ->where('slug', '[a-z0-9]+(?:-[a-z0-9]+)*')
    ->name('story-library.show');

Route::get('/storybook/library/{slug}/images/{file}', [StoryLibraryController::class, 'image'])
    ->where('slug', '[a-z0-9]+(?:-[a-z0-9]+)*')
    ->where('file', '[0-9]{2,}\.(?:jpg|jpeg|png|webp)')
    ->name('story-library.image');

// "Mark as read" and its Undo, for signed-in readers.
Route::middleware(['auth', 'throttle:60,1'])->where(['slug' => '[a-z0-9]+(?:-[a-z0-9]+)*'])->group(function () {
    Route::post('/storybook/library/{slug}/read', [ReadStoryController::class, 'store'])->name('story-library.read');
    Route::delete('/storybook/library/{slug}/read', [ReadStoryController::class, 'destroy']);
});

// The old story generator lived at /storybook. Send that address to the shelf.
Route::redirect('/storybook', '/storybook/library');
