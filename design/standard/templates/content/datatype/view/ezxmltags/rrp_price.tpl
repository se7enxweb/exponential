{* Library tag rrp_price (content.ini [rrp_price]). A price compared with the manufacturer's recommended retail price, inside a sentence.
   Commerce family layout (stylesheets/customtags/commerce.css); every value comes escaped from $customtag.
   Override this template per design. *}
<span class="exp-tag exp-tag-rrp-price exp-cm exp-cm--inline" data-exp-tag="rrp_price">{if and( $customtag.attr.price|ne( '' ), $customtag.attr.rrp|ne( '' ) )}<span class="exp-cm__say">{'%1 instead of the recommended retail price of %2'|i18n( 'design/standard/content/datatype/customtag', , hash( '%1', concat( $customtag.attr.price, ' ', $customtag.attr.currency|upcase ), '%2', concat( $customtag.attr.rrp, ' ', $customtag.attr.currency|upcase ) ) )}</span>{/if}</span>{$customtag.assets}
