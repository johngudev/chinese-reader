<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Storybook Library
    |--------------------------------------------------------------------------
    |
    | A shared shelf of finished, illustrated stories. Public: every visitor,
    | signed in or not, opens the same story files.
    |
    | The folder below IS the library. There is nothing to publish:
    |
    |   {path}/{slug}/story.json      a valid file here is a story on the shelf
    |   {path}/{slug}/01.jpg, 02.jpg  its chapter illustrations (may arrive later)
    |
    | Add, replace or delete a file and the next page view shows it. No
    | command, import, index or cache clear is involved, and no story is
    | stored in MySQL.
    |
    */

    // Master switch. Off = the routes answer 404 and the nav links are hidden.
    'enabled' => (bool) env('STORY_LIBRARY_ENABLED', true),

    // The folder that holds one sub-folder per story. Outside the public
    // web root; pictures are served through the library's own route.
    'path' => env('STORY_LIBRARY_PATH', base_path('content/stories')),

    // Cards per shelf page.
    'per_page' => 24,

    // The story shown at the top of the home page, by folder name. Empty,
    // or a story that is no longer in the folder = the newest story.
    'featured' => env('STORY_LIBRARY_FEATURED', '2026-12-19-a-picture-for-mom'),

];
