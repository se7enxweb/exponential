{* Library tag gift_card (content.ini [gift_card]). A gift card offer with its value range, image and a link to buy it.
   Commerce family layout (stylesheets/customtags/commerce.css); every value comes escaped from $customtag.
   Override this template per design. *}
<section class="exp-tag exp-tag-gift-card exp-cm exp-cm--block" data-exp-tag="gift_card"{if $customtag.attr.title|ne( '' )} aria-labelledby="{$customtag.id}"{/if}>
{if $customtag.attr.image|ne( '' )}<img class="exp-cm__image" src="{$customtag.attr.image}" alt="{$customtag.attr.alt}" loading="lazy" decoding="async">{/if}
{if $customtag.attr.title|ne( '' )}<h3 class="exp-cm__title exp-tag-gift-card__title" id="{$customtag.id}">{$customtag.attr.title}</h3>{/if}
{if and( $customtag.attr.price_from|ne( '' ), $customtag.attr.price_to|ne( '' ) )}<p class="exp-cm__say">{'Values from %1 to %2'|i18n( 'design/standard/content/datatype/customtag', , hash( '%1', concat( $customtag.attr.price_from, ' ', $customtag.attr.currency|upcase ), '%2', concat( $customtag.attr.price_to, ' ', $customtag.attr.currency|upcase ) ) )}</p>{/if}
{if $content|trim|ne( '' )}<div class="exp-cm__body">{$content}</div>{/if}
{if $customtag.attr.url|ne( '' )}<p class="exp-cm__actions"><a class="exp-cm__action" href="{$customtag.attr.url}">{if $customtag.attr.label|ne( '' )}{$customtag.attr.label}{else}{'Buy a gift card'|i18n( 'design/standard/content/datatype/customtag' )}{/if}</a></p>{/if}
</section>{$customtag.assets}
