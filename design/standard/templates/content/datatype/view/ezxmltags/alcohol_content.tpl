{* Library tag alcohol_content (content.ini [alcohol_content]). The alcohol by volume of a drink inside a sentence.
   Commerce family layout (stylesheets/customtags/commerce.css); every value comes escaped from $customtag.
   Override this template per design. *}
<span class="exp-tag exp-tag-alcohol-content exp-cm exp-cm--inline" data-exp-tag="alcohol_content">{if $customtag.attr.abv|ne( '' )}<span class="exp-cm__say">{'%1 % vol'|i18n( 'design/standard/content/datatype/customtag', , hash( '%1', $customtag.attr.abv ) )}</span>{/if}</span>{$customtag.assets}
