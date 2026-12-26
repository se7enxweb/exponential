{* Library tag delivery_estimate (content.ini [delivery_estimate]). The expected delivery time in working days inside a sentence.
   Commerce family layout (stylesheets/customtags/commerce.css); every value comes escaped from $customtag.
   Override this template per design. *}
<span class="exp-tag exp-tag-delivery-estimate exp-cm exp-cm--inline" data-exp-tag="delivery_estimate">{if and( $customtag.attr.min_days|ne( '' ), $customtag.attr.max_days|ne( '' ) )}<span class="exp-cm__say">{'Delivery in %1 to %2 working days'|i18n( 'design/standard/content/datatype/customtag', , hash( '%1', $customtag.attr.min_days, '%2', $customtag.attr.max_days ) )}</span>{/if}</span>{$customtag.assets}
