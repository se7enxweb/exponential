{* Library tag verified_purchase_badge (content.ini [verified_purchase_badge]). A mark that a review comes from a customer who bought the product, inside a sentence.
   Commerce family layout (stylesheets/customtags/commerce.css); every value comes escaped from $customtag.
   Override this template per design. *}
<span class="exp-tag exp-tag-verified-purchase-badge exp-cm exp-cm--inline" data-exp-tag="verified_purchase_badge">{if true()}<span class="exp-cm__say">{'Verified purchase'|i18n( 'design/standard/content/datatype/customtag' )}</span>{/if}</span>{$customtag.assets}
