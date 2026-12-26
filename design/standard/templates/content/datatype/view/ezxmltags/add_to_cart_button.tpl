{* Library tag add_to_cart_button (content.ini [add_to_cart_button]). A button that puts a product of the shop into the basket.
   Commerce family layout (stylesheets/customtags/commerce.css); every value comes escaped from $customtag.
   Override this template per design. *}
<div class="exp-tag exp-tag-add-to-cart-button exp-cm exp-cm--block" data-exp-tag="add_to_cart_button">
{if $customtag.attr.quantity|ne( '' )}<dl class="exp-cm__facts">{if $customtag.attr.quantity|ne( '' )}<div class="exp-cm__fact"><dt>{'Quantity'|i18n( 'design/standard/content/datatype/customtag' )}</dt><dd>{$customtag.attr.quantity}</dd></div>{/if}</dl>{/if}
{if $customtag.attr.object|ne( '' )}<form class="exp-cm__form" method="post" action={'content/action'|ezurl}><input type="hidden" name="ContentObjectID" value="{$customtag.attr.object}">{if $customtag.attr.quantity|ne( '' )}<input type="hidden" name="Quantity" value="{$customtag.attr.quantity}">{/if}<button type="submit" class="exp-cm__action" name="ActionAddToBasket" value="1">{if $customtag.attr.label|ne( '' )}{$customtag.attr.label}{else}{'Add to basket'|i18n( 'design/standard/content/datatype/customtag' )}{/if}</button></form>{/if}
</div>{$customtag.assets}
