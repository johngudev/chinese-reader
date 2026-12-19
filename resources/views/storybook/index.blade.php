@php
    // Everything the page script needs. No vocabulary list and no story is
    // sent with the page: the HSK list stays on the server.
    $config = [
        'generateUrl'     => route('storybook.generate'),
        'topicMax'        => $topicMax,
        'wordsMax'        => $wordsMax,
        'deadlineSeconds' => $deadlineSeconds,
        'characterCount'  => $characterCount,
        'wordCount'       => $wordCount,
        'ideas'           => array_values((array) config('storybook.ideas', [])),
    ];
@endphp

<x-public-layout title="Storybook">
    <x-slot name="meta">
        <meta name="robots" content="noindex">
        {{-- Type used by the Storybook design. Same font host the layout already uses for Noto Serif SC. --}}
        <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Lora:ital,wght@0,400;0,700;1,400&display=swap" rel="stylesheet">
    </x-slot>

    @include('storybook._styles')

    <div class="sb" x-data="storybook(@js($config))" x-cloak @keydown.escape.window="clearSelection()">
        @include('storybook._form')
        @include('storybook._reader')
        @include('storybook._print')
    </div>

    @include('storybook._script')
</x-public-layout>
