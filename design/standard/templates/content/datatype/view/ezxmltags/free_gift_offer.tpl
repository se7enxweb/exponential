{* Library tag free_gift_offer (content.ini [free_gift_offer]). A free gift with an order, from a minimum order value.
   Commerce family layout (stylesheets/customtags/commerce.css); every value comes escaped from $customtag.
   Override this template per design. *}
<aside class="exp-tag exp-tag-free-gift-offer exp-cm exp-cm--block" data-exp-tag="free_gift_offer" role="note"{if $customtag.attr.title|ne( '' )} aria-labelledby="{$customtag.id}"{/if}>
{if $customtag.attr.image|ne( '' )}<img class="exp-cm__image" src="{$customtag.attr.image}" alt="{$customtag.attr.alt}" loading="lazy" decoding="async">{/if}
{if $customtag.attr.title|ne( '' )}<h3 class="exp-cm__title exp-tag-free-gift-offer__title" id="{$customtag.id}">{$customtag.attr.title}</h3>{/if}
{if $customtag.attr.minimum|ne( '' )}<p class="exp-cm__say">{'Free with orders from %1'|i18n( 'design/standard/content/datatype/customtag', , hash( '%1', concat( $customtag.attr.minimum, ' ', $customtag.attr.currency|upcase ) ) )}</p>{/if}
{if $content|trim|ne( '' )}<div class="exp-cm__body">{$content}</div>{/if}
{if $customtag.attr.terms_url|ne( '' )}<p class="exp-cm__links">{if $customtag.attr.terms_url|ne( '' )}<a class="exp-cm__link" href="{$customtag.attr.terms_url}">{'Terms and conditions'|i18n( 'design/standard/content/datatype/customtag' )}</a> {/if}</p>{/if}
</aside>{$customtag.assets}
