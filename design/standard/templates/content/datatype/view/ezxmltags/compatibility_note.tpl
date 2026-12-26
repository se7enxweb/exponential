{* Library tag compatibility_note (content.ini [compatibility_note]). Which models or devices a part or accessory fits, inside a sentence.
   Commerce family layout (stylesheets/customtags/commerce.css); every value comes escaped from $customtag.
   Override this template per design. *}
<span class="exp-tag exp-tag-compatibility-note exp-cm exp-cm--inline" data-exp-tag="compatibility_note">{if $customtag.attr.compatible_with|ne( '' )}<span class="exp-cm__say">{'Fits: %1'|i18n( 'design/standard/content/datatype/customtag', , hash( '%1', $customtag.attr.compatible_with ) )}</span>{/if}</span>{$customtag.assets}
