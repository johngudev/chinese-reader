<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Anthropic API
    |--------------------------------------------------------------------------
    |
    | Configuration for the Anthropic (Claude) API used to generate texts.
    |
    */

    // Server-side API key. Read through config() so it also works when the
    // config is cached. (Storybook uses this; the older helpers still read
    // env('X_API_KEY') directly.)
    'key' => env('X_API_KEY'),

    // 'model' => 'claude-sonnet-4-6',// 'claude-haiku-4-5')',
    'model' => 'claude-haiku-4-5',

    'article_model' => 'claude-fable-5-2',   // AI article creator. Alternative: 'claude-opus-5-5'

    'storybook_model' => 'claude-sonnet-5-5',   // Storybook. Alternative: 'claude-fable-5-2'
];
