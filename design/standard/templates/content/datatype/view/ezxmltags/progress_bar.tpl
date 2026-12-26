{* Library tag progress_bar (content.ini [progress_bar], data family): Shows how far a task or project has come, as a bar with the percentage in words.
   Values come from $customtag, escaped (doc/eng-us/reference/custom-tags/data/progress_bar.md). Override per design. *}
<figure class="exp-tag exp-tag-progress-bar exp-tag-data exp-tag-data--card{if $customtag.attr.variant|ne( '' )} exp-tag-progress-bar--{$customtag.attr.variant}{/if}" data-exp-tag="progress_bar">
{def $pb_max=max( 1, $customtag.value.max ) $pb_pct=div( round( div( mul( min( $customtag.value.value, $pb_max ), 1000 ), $pb_max ) ), 10 )}<figcaption class="exp-tag-data__caption" id="{$customtag.id}">{$customtag.attr.label}</figcaption>
<progress class="exp-tag-data__meter" max="{$pb_max}" value="{min( $customtag.value.value, $pb_max )}" aria-labelledby="{$customtag.id}">{$pb_pct} %</progress>
<p class="exp-tag-data__asof">{'%value of %target'|i18n( 'content/customtags', , hash( '%value', $customtag.attr.value, '%target', $customtag.attr.max ) )} ({$pb_pct} %)</p>{undef $pb_max $pb_pct}
</figure>{$customtag.assets}
