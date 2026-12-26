{* Library tag trade_in_offer (content.ini [trade_in_offer]). An offer to trade in an old device or item for credit, up to an amount.
   Commerce family layout (stylesheets/customtags/commerce.css); every value comes escaped from $customtag.
   Override this template per design. *}
<aside class="exp-tag exp-tag-trade-in-offer exp-cm exp-cm--block" data-exp-tag="trade_in_offer" role="note"{if $customtag.attr.title|ne( '' )} aria-labelledby="{$customtag.id}"{/if}>
{if $customtag.attr.title|ne( '' )}<h3 class="exp-cm__title exp-tag-trade-in-offer__title" id="{$customtag.id}">{$customtag.attr.title}</h3>{/if}
{if $customtag.attr.amount|ne( '' )}<p class="exp-cm__say">{'Up to %1 credit'|i18n( 'design/standard/content/datatype/customtag', , hash( '%1', concat( $customtag.attr.amount, ' ', $customtag.attr.currency|upcase ) ) )}</p>{/if}
{if $content|trim|ne( '' )}<div class="exp-cm__body">{$content}</div>{/if}
{if $customtag.attr.terms_url|ne( '' )}<p class="exp-cm__links">{if $customtag.attr.terms_url|ne( '' )}<a class="exp-cm__link" href="{$customtag.attr.terms_url}">{'Terms and conditions'|i18n( 'design/standard/content/datatype/customtag' )}</a> {/if}</p>{/if}
{if $customtag.attr.url|ne( '' )}<p class="exp-cm__actions"><a class="exp-cm__action" href="{$customtag.attr.url}">{if $customtag.attr.label|ne( '' )}{$customtag.attr.label}{else}{'Value your device'|i18n( 'design/standard/content/datatype/customtag' )}{/if}</a></p>{/if}
</aside>{$customtag.assets}
