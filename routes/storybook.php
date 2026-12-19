<?php

use App\Http\Controllers\StorybookController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Storybook Routes
|--------------------------------------------------------------------------
| A temporary multi-chapter story, generated and read in the open tab.
| Nothing is saved, so there are only two routes: the page and the
| generate call. Admin-only for now -- the gate lives in
| StorybookController's constructor (User::isAdmin()).
|
| Pulled in via require from web.php, so these inherit the "web"
| middleware group (session, CSRF).
|
| throttle:12,60,storybook = 12 stories an hour per user. The third
| argument is a key prefix: without it, numeric throttles on different
| routes share one counter for a signed-in user.
*/

Route::middleware('auth')->group(function () {
    Route::get('/storybook', [StorybookController::class, 'index'])
        ->name('storybook');

    Route::post('/storybook/generate', [StorybookController::class, 'generate'])
        ->middleware('throttle:12,60,storybook')
        ->name('storybook.generate');
});
