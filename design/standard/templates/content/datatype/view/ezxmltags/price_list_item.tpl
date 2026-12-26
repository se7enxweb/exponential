{* Library tag price_list_item (content.ini [price_list_item]). One line of a price list: name, price and a short note.
   Commerce family layout (stylesheets/customtags/commerce.css); every value comes escaped from $customtag.
   Override this template per design. *}
<div class="exp-tag exp-tag-price-list-item exp-cm exp-cm--block" data-exp-tag="price_list_item">
{if $customtag.attr.name|ne( '' )}<h3 class="exp-cm__title exp-tag-price-list-item__title" id="{$customtag.id}">{$customtag.attr.name}</h3>{/if}
{if $customtag.attr.subtitle|ne( '' )}<p class="exp-cm__lead exp-tag-price-list-item__subtitle">{$customtag.attr.subtitle}</p>{/if}
{if $customtag.attr.price|ne( '' )}<p class="exp-cm__price"><data class="exp-cm__amount" value="{$customtag.attr.price}">{$customtag.attr.price}</data> <span class="exp-cm__currency">{$customtag.attr.currency|upcase}</span></p>{/if}
</div>{$customtag.assets}
