{* Library tag wholesale_price_table (content.ini [wholesale_price_table]). Prices that fall with the quantity ordered, as a table.
   Commerce family layout (stylesheets/customtags/commerce.css); every value comes escaped from $customtag.
   Override this template per design. *}
<section class="exp-tag exp-tag-wholesale-price-table exp-cm exp-cm--block" data-exp-tag="wholesale_price_table"{if $customtag.attr.title|ne( '' )} aria-labelledby="{$customtag.id}"{/if}>
{if $customtag.attr.title|ne( '' )}<h3 class="exp-cm__title exp-tag-wholesale-price-table__title" id="{$customtag.id}">{$customtag.attr.title}</h3>{/if}
{if $content|trim|ne( '' )}<div class="exp-cm__body">{$content}</div>{/if}
</section>{$customtag.assets}
