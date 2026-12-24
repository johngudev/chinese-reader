{{--
    "Words to try": the chapter's authored notes. Term and meaning on the
    left, example sentence on the right. Left out when there are none.

    $notes  from StoryPresenter::book()
    $live, $mark   see _tokens
--}}
@if ($notes !== [])
<section class="sl-voc">
    <div class="sl-k">Words to try</div>
    <div class="sl-vocbody">
        @foreach ($notes as $note)
        <div class="sl-vrow">
            <div><span class="sl-cn" lang="zh-Hans">@include('story-library._tokens', ['units' => $note['termUnits'], 'live' => $live, 'mark' => $mark ?? false])</span><small>{{ $note['meaning'] }}</small></div>
            <span class="sl-cn sl-sample" lang="zh-Hans">@include('story-library._tokens', ['units' => $note['exampleUnits'], 'live' => $live, 'mark' => $mark ?? false])</span>
        </div>
        @endforeach
    </div>
</section>
@endif
