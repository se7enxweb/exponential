{* Library tag minimum_order_note (content.ini [minimum_order_note]). The minimum order value of the shop inside a sentence.
   Commerce family layout (stylesheets/customtags/commerce.css); every value comes escaped from $customtag.
   Override this template per design. *}
<span class="exp-tag exp-tag-minimum-order-note exp-cm exp-cm--inline" data-exp-tag="minimum_order_note">{if $customtag.attr.minimum|ne( '' )}<span class="exp-cm__say">{'Minimum order value: %1'|i18n( 'design/standard/content/datatype/customtag', , hash( '%1', concat( $customtag.attr.minimum, ' ', $customtag.attr.currency|upcase ) ) )}</span>{/if}</span>{$customtag.assets}
