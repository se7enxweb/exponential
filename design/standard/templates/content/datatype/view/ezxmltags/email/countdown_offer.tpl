{* Library tag countdown_offer (content.ini [countdown_offer]) in e-mail (static: no script, no form, no button). A reduced price that is valid until a date, with the time left, such as an early bird offer.
   Commerce family layout (stylesheets/customtags/commerce.css); every value comes escaped from $customtag.
   Override this template per design. *}
<aside class="exp-tag exp-tag-countdown-offer exp-cm exp-cm--block" data-exp-tag="countdown_offer" role="note"{if $customtag.attr.title|ne( '' )} aria-labelledby="{$customtag.id}"{/if}>
{if $customtag.attr.title|ne( '' )}<h3 class="exp-cm__title exp-tag-countdown-offer__title" id="{$customtag.id}">{$customtag.attr.title}</h3>{/if}
{if $customtag.attr.price|ne( '' )}<p class="exp-cm__price">{if $customtag.attr.old_price|ne( '' )}<s class="exp-cm__old-price"><span class="exp-cm__sr">{'Previous price:'|i18n( 'design/standard/content/datatype/customtag' )} </span><data class="exp-cm__amount" value="{$customtag.attr.old_price}">{$customtag.attr.old_price}</data> <span class="exp-cm__currency">{$customtag.attr.currency|upcase}</span></s> {/if}<data class="exp-cm__amount" value="{$customtag.attr.price}">{$customtag.attr.price}</data> <span class="exp-cm__currency">{$customtag.attr.currency|upcase}</span></p>{/if}
{if $customtag.attr.deadline|ne( '' )}<p class="exp-cm__countdown">{'Ends on'|i18n( 'design/standard/content/datatype/customtag' )} <time datetime="{$customtag.attr.deadline}">{$customtag.value.deadline.timestamp|l10n( 'shortdate' )}</time></p>{/if}
{if $content|trim|ne( '' )}<div class="exp-cm__body">{$content}</div>{/if}
{if $customtag.attr.url|ne( '' )}<p class="exp-cm__actions"><a class="exp-cm__action" href="{$customtag.attr.url}">{if $customtag.attr.label|ne( '' )}{$customtag.attr.label}{else}{'Book early'|i18n( 'design/standard/content/datatype/customtag' )}{/if}</a></p>{/if}
</aside>
