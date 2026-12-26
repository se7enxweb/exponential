{* Library tag add_to_wishlist (content.ini [add_to_wishlist]). A button that puts a product of the shop on the reader's wish list.
   Commerce family layout (stylesheets/customtags/commerce.css); every value comes escaped from $customtag.
   Override this template per design. *}
<div class="exp-tag exp-tag-add-to-wishlist exp-cm exp-cm--block" data-exp-tag="add_to_wishlist">
{if $customtag.attr.object|ne( '' )}<form class="exp-cm__form" method="post" action={'content/action'|ezurl}><input type="hidden" name="ContentObjectID" value="{$customtag.attr.object}"><button type="submit" class="exp-cm__action" name="ActionAddToWishList" value="1">{if $customtag.attr.label|ne( '' )}{$customtag.attr.label}{else}{'Add to wish list'|i18n( 'design/standard/content/datatype/customtag' )}{/if}</button></form>{/if}
</div>{$customtag.assets}
