{* Library tag significance_test (content.ini [significance_test], data family): The result of a statistical test: the test used, statistic, degrees of freedom, p-value, effect size and whether it is significant at the level chosen.
   Values come from $customtag, escaped (doc/eng-us/reference/custom-tags/data/significance_test.md). Override per design. *}
<aside class="exp-tag exp-tag-significance-test exp-tag-data exp-tag-data--card" data-exp-tag="significance_test">
<p class="exp-tag-data__title" id="{$customtag.id}">{$customtag.attr.test}</p>
<p class="exp-tag-data__figure">p = {$customtag.attr.p_value}</p>
<p><span class="exp-tag-data__badge exp-tag-data__badge--{if $customtag.value.p_value|lt( $customtag.value.alpha )}true{else}mixed{/if}">{if $customtag.value.p_value|lt( $customtag.value.alpha )}{'Significant at %alpha'|i18n( 'content/customtags', , hash( '%alpha', $customtag.attr.alpha ) )}{else}{'Not significant at %alpha'|i18n( 'content/customtags', , hash( '%alpha', $customtag.attr.alpha ) )}{/if}</span></p>
<p class="exp-tag-data__when">{if $customtag.attr.statistic|ne( '' )}{'Statistic'|i18n( 'content/customtags' )} {$customtag.attr.statistic}{/if}{if $customtag.attr.df|ne( '' )}, df = {$customtag.attr.df}{/if}{if $customtag.attr.effect|ne( '' )}, {$customtag.attr.effect}{/if}{if $customtag.attr.n|ne( '' )}, n = {$customtag.attr.n}{/if}</p>
<div class="exp-tag-data__body">{$content}</div>
</aside>{$customtag.assets}
