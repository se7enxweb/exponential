{* Library tag recurring_giving_cta (content.ini [recurring_giving_cta]). An invitation to give a monthly amount instead of once, with what it achieves.
   Commerce family layout (stylesheets/customtags/commerce.css); every value comes escaped from $customtag.
   Override this template per design. *}
<section class="exp-tag exp-tag-recurring-giving-cta exp-cm exp-cm--block" data-exp-tag="recurring_giving_cta"{if $customtag.attr.title|ne( '' )} aria-labelledby="{$customtag.id}"{/if}>
{if $customtag.attr.title|ne( '' )}<h3 class="exp-cm__title exp-tag-recurring-giving-cta__title" id="{$customtag.id}">{$customtag.attr.title}</h3>{/if}
{if or( $customtag.attr.amount|ne( '' ), $customtag.attr.impact|ne( '' ) )}<dl class="exp-cm__facts">{if $customtag.attr.amount|ne( '' )}<div class="exp-cm__fact"><dt>{'Amount'|i18n( 'design/standard/content/datatype/customtag' )}</dt><dd><data class="exp-cm__amount" value="{$customtag.attr.amount}">{$customtag.attr.amount}</data> <span class="exp-cm__currency">{$customtag.attr.currency|upcase}</span></dd></div>{/if}{if $customtag.attr.impact|ne( '' )}<div class="exp-cm__fact"><dt>{'What it achieves'|i18n( 'design/standard/content/datatype/customtag' )}</dt><dd>{$customtag.attr.impact}</dd></div>{/if}</dl>{/if}
{if $content|trim|ne( '' )}<div class="exp-cm__body">{$content}</div>{/if}
{if $customtag.attr.url|ne( '' )}<p class="exp-cm__actions"><a class="exp-cm__action" href="{$customtag.attr.url}">{if $customtag.attr.label|ne( '' )}{$customtag.attr.label}{else}{'Give monthly'|i18n( 'design/standard/content/datatype/customtag' )}{/if}</a></p>{/if}
</section>{$customtag.assets}
