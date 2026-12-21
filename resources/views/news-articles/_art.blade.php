{{--
    One illustration, or a quiet placeholder carrying its label.

    $picture  ['url' => string|null, 'alt' => string]
    $eager    true = load at once (the picture on screen first)

    The placeholder shows when the file is not there yet, and also takes
    over if the picture fails to load (corrupt bytes, half-uploaded file).
    The article text never waits on a picture.
--}}
@if ($picture['url'])
<img class="na-art" src="{{ $picture['url'] }}" alt="{{ $picture['alt'] }}" @if (empty($eager)) loading="lazy" @endif decoding="async" onerror="this.hidden=true;this.nextElementSibling.hidden=false"><div class="na-art na-art-missing" role="img" aria-label="{{ $picture['alt'] }}" hidden><span>{{ $picture['alt'] }}</span></div>
@else
<div class="na-art na-art-missing" role="img" aria-label="{{ $picture['alt'] }}"><span>{{ $picture['alt'] }}</span></div>
@endif
