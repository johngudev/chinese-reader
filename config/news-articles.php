<?php

return [

    /*
    |--------------------------------------------------------------------------
    | News
    |--------------------------------------------------------------------------
    |
    | Short news articles in simple Chinese. Public: every visitor, signed in
    | or not, opens the same article files.
    |
    | The folder below IS the news archive. There is nothing to publish:
    |
    |   {path}/{slug}/story.json   a valid file here is an article on the shelf
    |   {path}/{slug}/01.webp      its illustration (may arrive later)
    |
    | Add, replace or delete a file and the next page view shows it. No
    | command, import, index or cache clear is involved, and no article is
    | stored in MySQL.
    |
    | News is a feature of its own. It began as a copy of the Storybook
    | Library and shares no code or settings with it: a change to one does
    | not reach the other. The file keeps the name story.json so one
    | authoring format serves both.
    |
    */

    // Master switch. Off = the routes answer 404 and the nav links are hidden.
    // Off for now (December 2026); the articles stay in the folder below. To
    // bring News back, change false to true.
    'enabled' => (bool) env('NEWS_ARTICLES_ENABLED', false),

    // The folder that holds one sub-folder per article. Outside the public
    // web root; pictures are served through News's own route.
    'path' => env('NEWS_ARTICLES_PATH', base_path('content/news-articles')),

    // Cards per shelf page.
    'per_page' => 24,

];
