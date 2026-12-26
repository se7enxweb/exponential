{* Library tag savings_badge (content.ini [savings_badge]). The amount the reader saves, such as save 20 EUR, inside a sentence.
   Commerce family layout (stylesheets/customtags/commerce.css); every value comes escaped from $customtag.
   Override this template per design. *}
<span class="exp-tag exp-tag-savings-badge exp-cm exp-cm--inline" data-exp-tag="savings_badge">{if $customtag.attr.amount|ne( '' )}<span class="exp-cm__say">{'Save %1'|i18n( 'design/standard/content/datatype/customtag', , hash( '%1', concat( $customtag.attr.amount, ' ', $customtag.attr.currency|upcase ) ) )}</span>{/if}</span>{$customtag.assets}
