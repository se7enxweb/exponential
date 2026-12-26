{* Library tag installment_info (content.ini [installment_info]). A price paid in monthly installments, inside a sentence.
   Commerce family layout (stylesheets/customtags/commerce.css); every value comes escaped from $customtag.
   Override this template per design. *}
<span class="exp-tag exp-tag-installment-info exp-cm exp-cm--inline" data-exp-tag="installment_info">{if and( $customtag.attr.price|ne( '' ), $customtag.attr.installments|ne( '' ) )}<span class="exp-cm__say">{'%2 monthly payments of %1'|i18n( 'design/standard/content/datatype/customtag', , hash( '%1', concat( $customtag.attr.price, ' ', $customtag.attr.currency|upcase ), '%2', $customtag.attr.installments ) )}</span>{/if}</span>{$customtag.assets}
