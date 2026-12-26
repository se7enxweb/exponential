{* Library tag deposit_return_note (content.ini [deposit_return_note]). The deposit charged on bottles or containers, refunded on return.
   Commerce family layout (stylesheets/customtags/commerce.css); every value comes escaped from $customtag.
   Override this template per design. *}
<span class="exp-tag exp-tag-deposit-return-note exp-cm exp-cm--inline" data-exp-tag="deposit_return_note">{if $customtag.attr.amount|ne( '' )}<span class="exp-cm__say">{'plus %1 deposit'|i18n( 'design/standard/content/datatype/customtag', , hash( '%1', concat( $customtag.attr.amount, ' ', $customtag.attr.currency|upcase ) ) )}</span>{/if}</span>{$customtag.assets}
