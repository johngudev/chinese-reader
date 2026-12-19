{{-- One line icon. Paths come from the Storybook interface design
     (design/Interface-Screens.html). Usage: @include('storybook._icon', ['name' => 'plus']) --}}
@php
    $paths = [
        'chevron-down' => 'm6 9 6 6 6-6',
        'dice'         => 'M5 2.5h14A2.5 2.5 0 0 1 21.5 5v14a2.5 2.5 0 0 1-2.5 2.5H5A2.5 2.5 0 0 1 2.5 19V5A2.5 2.5 0 0 1 5 2.5ZM7.5 7.5h.2m8.6 9h.2M12 12h.2M7.5 16.5h.2m8.6-9h.2',
        'x'            => 'M6 6l12 12M6 18 18 6',
        'plus'         => 'M12 5v14M5 12h14',
        'arrow-right'  => 'M4 12h16m-7-7 7 7-7 7',
        'arrow-left'   => 'M20 12H4m7 7-7-7 7-7',
        'info'         => 'M22 12a10 10 0 1 1-20 0 10 10 0 0 1 20 0ZM12 11v5m0-9v.3',
        'book'         => 'M12 6v15C9 18 5 18 2 18V4c4 0 7 0 10 2Zm0 0c3-2 6-2 10-2v14c-4 0-7 0-10 3',
        'printer'      => 'M6 9V3h12v6M6 17H4a2 2 0 0 1-2-2v-4a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v4a2 2 0 0 1-2 2h-2M6 14h12v7H6zM18 11.5h.2',
        'translate'    => 'M2 5h12M8 2v3M5 8c1 4 4 6 7 7M12 5c-1 6-5 10-10 12m10 4 5-13 5 13m-8-4h6',
        'search'       => 'M18 10.5A7.5 7.5 0 1 1 3 10.5a7.5 7.5 0 1 1 15 0ZM16 16l5 5',
        'pencil'       => 'M5 14 16 3a2 2 0 0 1 3 0l2 2a2 2 0 0 1 0 3L10 19l-7 2zM14 5l5 5',
        'copy'         => 'M9 9h11v11H9zM5 15H4V4h11v1',
    ];
@endphp
<svg class="sb-ico" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="{{ $paths[$name] ?? '' }}"/></svg>
