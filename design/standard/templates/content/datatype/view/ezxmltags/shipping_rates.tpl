{* Library tag shipping_rates (content.ini [shipping_rates]). A table of shipping costs by country, weight or method.
   Commerce family layout (stylesheets/customtags/commerce.css); every value comes escaped from $customtag.
   Override this template per design. *}
<section class="exp-tag exp-tag-shipping-rates exp-cm exp-cm--block" data-exp-tag="shipping_rates"{if $customtag.attr.title|ne( '' )} aria-labelledby="{$customtag.id}"{/if}>
{if $customtag.attr.title|ne( '' )}<h3 class="exp-cm__title exp-tag-shipping-rates__title" id="{$customtag.id}">{$customtag.attr.title}</h3>{/if}
{if $customtag.attr.free_from|ne( '' )}<p class="exp-cm__say">{'Free shipping on orders from %1'|i18n( 'design/standard/content/datatype/customtag', , hash( '%1', concat( $customtag.attr.free_from, ' ', $customtag.attr.currency|upcase ) ) )}</p>{/if}
{if $content|trim|ne( '' )}<div class="exp-cm__body">{$content}</div>{/if}
</section>{$customtag.assets}
