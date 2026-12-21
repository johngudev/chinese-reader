{{--
    "Words to try": the chapter's authored notes. Term and meaning on the
    left, example sentence on the right. Left out when there are none.

    $notes  from ArticlePresenter::article()
    $live   see _tokens
--}}
@if ($notes !== [])
<section class="na-voc">
    <div class="na-k">Words to try</div>
    <div class="na-vocbody">
        @foreach ($notes as $note)
        <div class="na-vrow">
            <div><span class="na-cn" lang="zh-Hans">@include('news-articles._tokens', ['units' => $note['termUnits'], 'live' => $live])</span><small>{{ $note['meaning'] }}</small></div>
            <span class="na-cn na-sample" lang="zh-Hans">@include('news-articles._tokens', ['units' => $note['exampleUnits'], 'live' => $live])</span>
        </div>
        @endforeach
    </div>
</section>
@endif
