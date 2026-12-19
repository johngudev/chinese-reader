<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Storybook
    |--------------------------------------------------------------------------
    |
    | A temporary, multi-chapter story generated for the signed-in learner and
    | shown in the open tab only. Nothing is saved. Admin-only for now (the
    | gate is User::isAdmin(), in StorybookController).
    |
    | The model is config('anthropic.storybook_model') and the key is
    | config('anthropic.key'), both in config/anthropic.php.
    |
    */

    // Master switch. Off = the routes answer 403 and the nav link is hidden.
    'enabled' => (bool) env('STORYBOOK_ENABLED', true),

    // Form limits.
    'topic_max'           => 160,
    'preferred_words_max' => 5,

    // How deeply the model thinks before writing: low, medium, high, xhigh
    // or max. The model thinks by default; this controls how much.
    // Lower is faster and cheaper.
    'effort' => env('STORYBOOK_EFFORT', 'medium'),

    // Ceiling on thinking + story tokens for one call, by chapter count.
    // A ceiling, not a charge: only tokens actually used are billed.
    'max_tokens' => [
        1 => 32000,
        3 => 64000,
    ],

    // Seconds one generate request may wait for the model. Must stay below
    // the web server's own limit on production.
    'deadline_seconds' => (int) env('STORYBOOK_DEADLINE_SECONDS', 600),

    // Refuse to send a vocabulary list larger than this (bytes of JSON).
    'max_input_bytes' => 200000,

    // Refuse a reply larger than this (bytes of JSON).
    'max_story_bytes' => 262144,

    // "Surprise me" fills the story idea with one of these. Plain, everyday
    // premises work best with a small vocabulary.
    'ideas' => [
        'Two strangers keep missing the same bus.',
        'Two classmates walk home after night school. One of them has a three-minute story to tell.',
        'A student finds a phone on the train and tries to give it back.',
        'A new neighbor keeps leaving food at the door.',
        'A father and daughter cook dinner together for the first time.',
        'Someone waits at a restaurant for a friend who is very late.',
        'A shop owner and a customer who looks at everything and never buys.',
        'A teacher loses her book on the first day of class.',
        'Two friends plan a trip but cannot agree on where to go.',
        'A boy teaches his grandmother how to use a phone.',
        'It is raining. There is one umbrella and two people going different ways.',
        'A cat visits the same coffee shop every morning.',
    ],

    // Local development only. When set, generate() returns this JSON file
    // instead of calling the model, so the reader and print sheets can be
    // tried without spending tokens. A relative path is taken from the
    // project root, e.g. storage/app/storybook/three-minutes.json.
    // Never set this on production.
    'fake_response_path' => env('STORYBOOK_FAKE_RESPONSE_PATH'),

];
