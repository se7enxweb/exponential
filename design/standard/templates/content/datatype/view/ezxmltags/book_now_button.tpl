{* Library tag book_now_button (content.ini [book_now_button]). A button that leads to booking a room, table, ticket or service, with an optional price from.
   Commerce family layout (stylesheets/customtags/commerce.css); every value comes escaped from $customtag.
   Override this template per design. *}
<div class="exp-tag exp-tag-book-now-button exp-cm exp-cm--block" data-exp-tag="book_now_button">
{if $customtag.attr.price|ne( '' )}<p class="exp-cm__price"><data class="exp-cm__amount" value="{$customtag.attr.price}">{$customtag.attr.price}</data> <span class="exp-cm__currency">{$customtag.attr.currency|upcase}</span></p>{/if}
{if $customtag.attr.url|ne( '' )}<p class="exp-cm__actions"><a class="exp-cm__action" href="{$customtag.attr.url}">{if $customtag.attr.label|ne( '' )}{$customtag.attr.label}{else}{'Book now'|i18n( 'design/standard/content/datatype/customtag' )}{/if}</a></p>{/if}
</div>{$customtag.assets}
