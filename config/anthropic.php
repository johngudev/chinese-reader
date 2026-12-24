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

    // 'model' => 'claude-sonnet-4-6',// 'claude-haiku-4-5')',
    'model' => 'claude-haiku-4-5',   // only the home page's visitor form (getStoryFromAnthropic)

    // Generated texts for signed-in readers (App\Services\Texts).
    'text_model'  => 'claude-haiku-5-5',
    'text_effort' => 'medium',   // how hard it thinks: 'low' is faster, 'high' is more careful

    'article_model' => 'claude-fable-5-2',   // AI article creator. Alternative: 'claude-opus-5-5'
];
