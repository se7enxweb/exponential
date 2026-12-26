{* Library tag print_page_marker (content.ini [print_page_marker], family layout): marks where a page of the printed edition begins, so readers can cite page numbers.
   Values come from $customtag only, escaped by default. Styles: stylesheets/customtags/layout.css. *}
<span class="exp-tag exp-tag-print-page-marker" data-exp-tag="print_page_marker" id="page-{$customtag.attr.page}" data-exp-page="{$customtag.attr.page}"><span class="exp-tag-sr">{'Page'|i18n( 'design/standard/content/datatype/customtag' )} {$customtag.attr.page}</span></span>{$customtag.assets}
