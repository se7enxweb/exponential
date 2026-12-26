{* Library tag print_link (content.ini [print_link], family layout): a button that opens the print dialog of the browser for the page.
   Values come from $customtag only, escaped by default. Styles: stylesheets/customtags/layout.css. *}
<p class="exp-tag exp-tag-print-link" data-exp-tag="print_link"><button type="button" class="exp-tag-print-link__button" hidden>{if $customtag.attr.label|ne( '' )}{$customtag.attr.label}{else}{'Print this page'|i18n( 'design/standard/content/datatype/customtag' )}{/if}</button></p>{$customtag.assets}
