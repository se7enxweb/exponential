{* Library tag gauge (content.ini [gauge], data family): Shows one value on a scale from a minimum to a maximum, as a half-circle dial with the value in words.
   Values come from $customtag, escaped (doc/eng-us/reference/custom-tags/data/gauge.md). Override per design. *}
<figure class="exp-tag exp-tag-gauge exp-tag-data exp-tag-data--card" data-exp-tag="gauge">
{def $ga_span=max( 1, sub( $customtag.value.max, $customtag.value.min ) ) $ga_pct=max( 0, min( 100, div( mul( sub( $customtag.value.value, $customtag.value.min ), 100 ), $ga_span ) ) )}
<svg class="exp-tag-chart__plot exp-tag-chart__plot--square exp-tag-data__dial" viewBox="0 0 42 24" aria-hidden="true" focusable="false"><circle class="exp-tag-chart__slice exp-tag-chart__stem--light" cx="21" cy="21" r="15.915" fill="none" stroke-width="5" stroke-dasharray="50 50" transform="rotate(180 21 21)"/><circle class="exp-tag-chart__slice exp-tag-chart__seg--0" cx="21" cy="21" r="15.915" fill="none" stroke-width="5" stroke-dasharray="{div( $ga_pct, 2 )} {sub( 100, div( $ga_pct, 2 ) )}" transform="rotate(180 21 21)"/></svg>
<span class="exp-tag-data__figure">{$customtag.attr.value}{if $customtag.attr.unit|ne( '' )} {$customtag.attr.unit}{/if}</span>
<figcaption class="exp-tag-data__caption">{$customtag.attr.label} ({$customtag.attr.min} &ndash; {$customtag.attr.max})</figcaption>{undef $ga_span $ga_pct}
</figure>{$customtag.assets}
