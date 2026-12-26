{* Library tag back_to_top (content.ini [back_to_top], family layout): a link that takes the reader back to the top of the page.
   Values come from $customtag only, escaped by default. Styles: stylesheets/customtags/layout.css. *}
<p class="exp-tag exp-tag-back-to-top" data-exp-tag="back_to_top"><a class="exp-tag-back-to-top__link" href="#top">{if $customtag.attr.label|ne( '' )}{$customtag.attr.label}{else}{'Back to top'|i18n( 'design/standard/content/datatype/customtag' )}{/if}</a></p>{$customtag.assets}
