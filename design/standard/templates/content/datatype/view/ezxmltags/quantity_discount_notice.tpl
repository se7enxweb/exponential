{* Library tag quantity_discount_notice (content.ini [quantity_discount_notice]). A discount from a quantity, such as 10 percent off from three items, inside a sentence.
   Commerce family layout (stylesheets/customtags/commerce.css); every value comes escaped from $customtag.
   Override this template per design. *}
<span class="exp-tag exp-tag-quantity-discount-notice exp-cm exp-cm--inline" data-exp-tag="quantity_discount_notice">{if and( $customtag.attr.quantity|ne( '' ), $customtag.attr.percent|ne( '' ) )}<span class="exp-cm__say">{'From %1 items: %2 % off'|i18n( 'design/standard/content/datatype/customtag', , hash( '%1', $customtag.attr.quantity, '%2', $customtag.attr.percent ) )}</span>{/if}</span>{$customtag.assets}
