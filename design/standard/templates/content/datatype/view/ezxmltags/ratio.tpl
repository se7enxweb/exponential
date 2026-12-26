{* Library tag ratio (content.ini [ratio], data family): An inline share such as 3 of 4, computed into a percentage in the sentence.
   Values come from $customtag, escaped (doc/eng-us/reference/custom-tags/data/ratio.md). Override per design. *}
<data class="exp-tag exp-tag-ratio exp-tag-data exp-tag-data--inline" data-exp-tag="ratio" value="{$customtag.attr.part}">
{def $ra_pct=cond( $customtag.value.total|gt( 0 ), div( round( div( mul( $customtag.value.part, 1000 ), $customtag.value.total ) ), 10 ), 0 )}{if $customtag.value.show|ne( 'percent' )}{$customtag.attr.part} {'of %total'|i18n( 'content/customtags', , hash( '%total', $customtag.attr.total ) )}{/if}{if $customtag.value.show|eq( 'both' )} ({$ra_pct}&nbsp;%){elseif $customtag.value.show|eq( 'percent' )}{$ra_pct}&nbsp;%{/if}{undef $ra_pct}
</data>{$customtag.assets}
