{* Library tag affiliate_product_box (content.ini [affiliate_product_box]). A product recommended with links to partner shops, marked as advertising.
   Commerce family layout (stylesheets/customtags/commerce.css); every value comes escaped from $customtag.
   Override this template per design. *}
<article class="exp-tag exp-tag-affiliate-product-box exp-cm exp-cm--block" data-exp-tag="affiliate_product_box"{if $customtag.attr.name|ne( '' )} aria-labelledby="{$customtag.id}"{/if}>
{if $customtag.attr.image|ne( '' )}<img class="exp-cm__image" src="{$customtag.attr.image}" alt="{$customtag.attr.alt}" loading="lazy" decoding="async">{/if}
{if $customtag.attr.name|ne( '' )}<h3 class="exp-cm__title exp-tag-affiliate-product-box__title" id="{$customtag.id}">{$customtag.attr.name}</h3>{/if}
{if $customtag.attr.price|ne( '' )}<p class="exp-cm__price"><data class="exp-cm__amount" value="{$customtag.attr.price}">{$customtag.attr.price}</data> <span class="exp-cm__currency">{$customtag.attr.currency|upcase}</span></p>{/if}
{if $customtag.attr.merchant|ne( '' )}<dl class="exp-cm__facts">{if $customtag.attr.merchant|ne( '' )}<div class="exp-cm__fact"><dt>{'Shop'|i18n( 'design/standard/content/datatype/customtag' )}</dt><dd>{$customtag.attr.merchant}</dd></div>{/if}</dl>{/if}
{if $content|trim|ne( '' )}<div class="exp-cm__body">{$content}</div>{/if}
{if $customtag.attr.url|ne( '' )}<p class="exp-cm__actions"><a class="exp-cm__action" href="{$customtag.attr.url}" rel="sponsored noopener">{if $customtag.attr.label|ne( '' )}{$customtag.attr.label}{else}{'View at the shop'|i18n( 'design/standard/content/datatype/customtag' )}{/if}</a>{if $customtag.attr.secondary_url|ne( '' )} <a class="exp-cm__action exp-cm__action--secondary" href="{$customtag.attr.secondary_url}">{if $customtag.attr.secondary_label|ne( '' )}{$customtag.attr.secondary_label}{else}{'More information'|i18n( 'design/standard/content/datatype/customtag' )}{/if}</a>{/if}</p>{/if}
</article>{$customtag.jsonld}{$customtag.assets}
