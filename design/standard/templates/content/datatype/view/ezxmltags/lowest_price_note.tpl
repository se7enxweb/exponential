{* Library tag lowest_price_note (content.ini [lowest_price_note]). The lowest price of the last 30 days before a price reduction, as EU price rules require.
   Commerce family layout (stylesheets/customtags/commerce.css); every value comes escaped from $customtag.
   Override this template per design. *}
<span class="exp-tag exp-tag-lowest-price-note exp-cm exp-cm--inline" data-exp-tag="lowest_price_note">{if and( $customtag.attr.price|ne( '' ), $customtag.attr.days|ne( '' ) )}<span class="exp-cm__say">{'Lowest price in the last %2 days: %1'|i18n( 'design/standard/content/datatype/customtag', , hash( '%1', concat( $customtag.attr.price, ' ', $customtag.attr.currency|upcase ), '%2', $customtag.attr.days ) )}</span>{/if}</span>{$customtag.assets}
