{* Library tag country_of_origin (content.ini [country_of_origin]). Where a product was made, inside a sentence.
   Commerce family layout (stylesheets/customtags/commerce.css); every value comes escaped from $customtag.
   Override this template per design. *}
<span class="exp-tag exp-tag-country-of-origin exp-cm exp-cm--inline" data-exp-tag="country_of_origin">{if $customtag.attr.country|ne( '' )}<span class="exp-cm__say">{'Made in %1'|i18n( 'design/standard/content/datatype/customtag', , hash( '%1', $customtag.attr.country ) )}</span>{/if}</span>{$customtag.assets}
