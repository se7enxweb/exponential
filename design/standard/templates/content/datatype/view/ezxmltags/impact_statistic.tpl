{* Library tag impact_statistic (content.ini [impact_statistic]). What a donation of a given amount achieves.
   Commerce family layout (stylesheets/customtags/commerce.css); every value comes escaped from $customtag.
   Override this template per design. *}
<aside class="exp-tag exp-tag-impact-statistic exp-cm exp-cm--block" data-exp-tag="impact_statistic" role="note">
{if and( $customtag.attr.amount|ne( '' ), $customtag.attr.impact|ne( '' ) )}<p class="exp-cm__say">{'%1 provides %2'|i18n( 'design/standard/content/datatype/customtag', , hash( '%1', concat( $customtag.attr.amount, ' ', $customtag.attr.currency|upcase ), '%2', $customtag.attr.impact ) )}</p>{/if}
{if $content|trim|ne( '' )}<div class="exp-cm__body">{$content}</div>{/if}
{if $customtag.attr.url|ne( '' )}<p class="exp-cm__actions"><a class="exp-cm__action" href="{$customtag.attr.url}">{if $customtag.attr.label|ne( '' )}{$customtag.attr.label}{else}{'Donate now'|i18n( 'design/standard/content/datatype/customtag' )}{/if}</a></p>{/if}
</aside>{$customtag.assets}
