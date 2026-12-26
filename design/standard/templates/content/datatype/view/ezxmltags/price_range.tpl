{* Library tag price_range (content.ini [price_range]). A price range from the lowest to the highest price inside a sentence.
   Commerce family layout (stylesheets/customtags/commerce.css); every value comes escaped from $customtag.
   Override this template per design. *}
<span class="exp-tag exp-tag-price-range exp-cm exp-cm--inline" data-exp-tag="price_range">{if and( $customtag.attr.price_from|ne( '' ), $customtag.attr.price_to|ne( '' ) )}<span class="exp-cm__say">{'from %1 to %2'|i18n( 'design/standard/content/datatype/customtag', , hash( '%1', concat( $customtag.attr.price_from, ' ', $customtag.attr.currency|upcase ), '%2', concat( $customtag.attr.price_to, ' ', $customtag.attr.currency|upcase ) ) )}</span>{/if}</span>{$customtag.assets}
