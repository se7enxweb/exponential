{* Library tag limited_stock_notice (content.ini [limited_stock_notice]). How many items of a product are left.
   Commerce family layout (stylesheets/customtags/commerce.css); every value comes escaped from $customtag.
   Override this template per design. *}
<span class="exp-tag exp-tag-limited-stock-notice exp-cm exp-cm--inline" data-exp-tag="limited_stock_notice">{if $customtag.attr.stock|ne( '' )}<span class="exp-cm__say">{'%1 left in stock'|i18n( 'design/standard/content/datatype/customtag', , hash( '%1', $customtag.attr.stock ) )}</span>{/if}</span>{$customtag.assets}
