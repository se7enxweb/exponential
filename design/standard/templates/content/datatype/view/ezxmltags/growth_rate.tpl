{* Library tag growth_rate (content.ini [growth_rate], data family): Computes the change between two values: absolute, in percent and, over several years, the compound annual growth rate.
   Values come from $customtag, escaped (doc/eng-us/reference/custom-tags/data/growth_rate.md). Override per design. *}
<figure class="exp-tag exp-tag-growth-rate exp-tag-data exp-tag-data--card" data-exp-tag="growth_rate"{if $customtag.attr.title|ne( '' )} aria-labelledby="{$customtag.id}"{/if}>
{if $customtag.attr.title|ne( '' )}<figcaption class="exp-tag-data__title" id="{$customtag.id}">{$customtag.attr.title}</figcaption>{/if}
{def $gr_a=$customtag.value.start $gr_b=$customtag.value.end $gr_n=$customtag.value.years $gr_lo=-0.99 $gr_hi=10 $gr_m=0 $gr_p=1}
<p class="exp-tag-data__figure">{if $gr_b|ge( $gr_a )}+{/if}{sub( $gr_b, $gr_a )}{if $customtag.attr.unit|ne( '' )} {$customtag.attr.unit}{/if}</p>
{if $gr_a|ne( 0 )}<p class="exp-tag-data__caption">{'Change'|i18n( 'content/customtags' )}: <span class="exp-tag-data__{if $gr_b|ge( $gr_a )}up{else}down{/if}">{div( round( mul( div( sub( $gr_b, $gr_a ), abs( $gr_a ) ), 1000 ) ), 10 )} %</span></p>{/if}
{if and( $gr_n|gt( 0 ), $gr_a|gt( 0 ), $gr_b|gt( 0 ) )}{for 1 to 60 as $gr_i}{set $gr_m=div( sum( $gr_lo, $gr_hi ), 2 ) $gr_p=1}{for 1 to $gr_n as $gr_j}{set $gr_p=mul( $gr_p, sum( 1, $gr_m ) )}{/for}{if mul( $gr_a, $gr_p )|gt( $gr_b )}{set $gr_hi=$gr_m}{else}{set $gr_lo=$gr_m}{/if}{/for}<p class="exp-tag-data__caption">{'Annual growth rate'|i18n( 'content/customtags' )}: {div( round( mul( $gr_m, 10000 ) ), 100 )} %</p>{/if}
{undef}
{if $content|trim|ne( '' )}<div class="exp-tag-data__note">{$content}</div>{/if}
</figure>{$customtag.assets}
