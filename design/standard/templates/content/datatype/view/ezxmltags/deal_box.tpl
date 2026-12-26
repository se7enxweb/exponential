{* Library tag deal_box (content.ini [deal_box]). A special offer with its price, validity, terms and a link to it.
   Commerce family layout (stylesheets/customtags/commerce.css); every value comes escaped from $customtag.
   Override this template per design. *}
<aside class="exp-tag exp-tag-deal-box exp-cm exp-cm--block" data-exp-tag="deal_box" role="note"{if $customtag.attr.title|ne( '' )} aria-labelledby="{$customtag.id}"{/if}>
{if $customtag.attr.title|ne( '' )}<h3 class="exp-cm__title exp-tag-deal-box__title" id="{$customtag.id}">{$customtag.attr.title}</h3>{/if}
{if $customtag.attr.price|ne( '' )}<p class="exp-cm__price">{if $customtag.attr.old_price|ne( '' )}<s class="exp-cm__old-price"><span class="exp-cm__sr">{'Previous price:'|i18n( 'design/standard/content/datatype/customtag' )} </span><data class="exp-cm__amount" value="{$customtag.attr.old_price}">{$customtag.attr.old_price}</data> <span class="exp-cm__currency">{$customtag.attr.currency|upcase}</span></s> {/if}<data class="exp-cm__amount" value="{$customtag.attr.price}">{$customtag.attr.price}</data> <span class="exp-cm__currency">{$customtag.attr.currency|upcase}</span></p>{/if}
{if $customtag.attr.valid_until|ne( '' )}<dl class="exp-cm__facts">{if $customtag.attr.valid_until|ne( '' )}<div class="exp-cm__fact"><dt>{'Valid until'|i18n( 'design/standard/content/datatype/customtag' )}</dt><dd><time datetime="{$customtag.attr.valid_until}">{$customtag.value.valid_until.timestamp|l10n( 'shortdate' )}</time></dd></div>{/if}</dl>{/if}
{if $content|trim|ne( '' )}<div class="exp-cm__body">{$content}</div>{/if}
{if $customtag.attr.terms_url|ne( '' )}<p class="exp-cm__links">{if $customtag.attr.terms_url|ne( '' )}<a class="exp-cm__link" href="{$customtag.attr.terms_url}">{'Terms and conditions'|i18n( 'design/standard/content/datatype/customtag' )}</a> {/if}</p>{/if}
{if $customtag.attr.url|ne( '' )}<p class="exp-cm__actions"><a class="exp-cm__action" href="{$customtag.attr.url}">{if $customtag.attr.label|ne( '' )}{$customtag.attr.label}{else}{'Get the offer'|i18n( 'design/standard/content/datatype/customtag' )}{/if}</a></p>{/if}
</aside>{$customtag.jsonld}{$customtag.assets}
