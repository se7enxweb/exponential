{* Library tag unit_price (content.ini [unit_price]). The price per unit of measure, such as per kilogram or litre, as price rules require.
   Commerce family layout (stylesheets/customtags/commerce.css); every value comes escaped from $customtag.
   Override this template per design. *}
<span class="exp-tag exp-tag-unit-price exp-cm exp-cm--inline" data-exp-tag="unit_price">{if and( $customtag.attr.price|ne( '' ), $customtag.attr.base_quantity|ne( '' ), $customtag.attr.unit|ne( '' ) )}<span class="exp-cm__say">{'%1 per %2 %3'|i18n( 'design/standard/content/datatype/customtag', , hash( '%1', concat( $customtag.attr.price, ' ', $customtag.attr.currency|upcase ), '%2', $customtag.attr.base_quantity, '%3', $customtag.attr.unit ) )}</span>{/if}</span>{$customtag.assets}
