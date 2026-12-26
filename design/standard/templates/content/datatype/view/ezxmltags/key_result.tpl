{* Library tag key_result (content.ini [key_result], data family): One measurable key result of an objective with start, current and target value and the progress between them.
   Values come from $customtag, escaped (doc/eng-us/reference/custom-tags/data/key_result.md). Override per design. *}
<div class="exp-tag exp-tag-key-result exp-tag-data exp-tag-data--entry" data-exp-tag="key_result">
{def $kr_p=0}{if $customtag.value.target|ne( $customtag.value.start )}{set $kr_p=max( 0, min( 100, round( mul( div( sub( $customtag.value.current, $customtag.value.start ), sub( $customtag.value.target, $customtag.value.start ) ), 100 ) ) ) )}{/if}
<p class="exp-tag-data__title">{$customtag.attr.title}</p>
<p><meter class="exp-tag-data__meter" min="0" max="100" value="{$kr_p}">{$kr_p} %</meter> {$customtag.attr.current} / {$customtag.attr.target}{if $customtag.attr.unit|ne( '' )} {$customtag.attr.unit}{/if} ({$kr_p} %)</p>{undef $kr_p}
</div>{$customtag.assets}
