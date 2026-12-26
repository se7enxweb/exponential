{* Library tag print_this_page (content.ini [print_this_page]). A button inside a sentence that opens the print dialog for the page.
   Commerce family layout (stylesheets/customtags/commerce.css); every value comes escaped from $customtag.
   Override this template per design. *}
<span class="exp-tag exp-tag-print-this-page exp-cm exp-cm--inline" data-exp-tag="print_this_page"><button type="button" class="exp-cm__share" data-exp-print hidden>{if $customtag.attr.label|ne( '' )}{$customtag.attr.label}{else}{'Print this page'|i18n( 'design/standard/content/datatype/customtag' )}{/if}</button></span>{$customtag.assets}
