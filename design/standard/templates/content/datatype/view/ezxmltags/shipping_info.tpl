{* Library tag shipping_info (content.ini [shipping_info]). How and how fast the shop ships, what it costs and from when it is free.
   Commerce family layout (stylesheets/customtags/commerce.css); every value comes escaped from $customtag.
   Override this template per design. *}
<section class="exp-tag exp-tag-shipping-info exp-cm exp-cm--block" data-exp-tag="shipping_info"{if $customtag.attr.title|ne( '' )} aria-labelledby="{$customtag.id}"{/if}>
{if $customtag.attr.title|ne( '' )}<h3 class="exp-cm__title exp-tag-shipping-info__title" id="{$customtag.id}">{$customtag.attr.title}</h3>{/if}
{if and( $customtag.attr.min_days|ne( '' ), $customtag.attr.max_days|ne( '' ) )}<p class="exp-cm__say">{'Delivery in %1 to %2 working days'|i18n( 'design/standard/content/datatype/customtag', , hash( '%1', $customtag.attr.min_days, '%2', $customtag.attr.max_days ) )}</p>{/if}{if $customtag.attr.free_from|ne( '' )}<p class="exp-cm__say">{'Free shipping on orders from %1'|i18n( 'design/standard/content/datatype/customtag', , hash( '%1', concat( $customtag.attr.free_from, ' ', $customtag.attr.currency|upcase ) ) )}</p>{/if}
{if $content|trim|ne( '' )}<div class="exp-cm__body">{$content}</div>{/if}
{if $customtag.attr.info_url|ne( '' )}<p class="exp-cm__links">{if $customtag.attr.info_url|ne( '' )}<a class="exp-cm__link" href="{$customtag.attr.info_url}">{'More information'|i18n( 'design/standard/content/datatype/customtag' )}</a> {/if}</p>{/if}
</section>{$customtag.assets}
