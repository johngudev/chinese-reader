{{--
    The definition panel: the tapped word as it is used in that spot --
    its spelling, full pinyin and meaning -- whatever the pinyin setting.
    Closed with the × button, Escape or a click anywhere else.
--}}
<div class="na-def" x-ref="def" x-show="def" x-cloak role="status" aria-live="polite">
    <button type="button" aria-label="Close" @click.stop="closeDef()">×</button>
    <b class="na-cn" lang="zh-Hans" x-text="def ? def.text : ''"></b><span class="na-pron" x-text="def ? def.py : ''"></span>
    <div x-text="def ? def.gloss : ''"></div>
</div>
