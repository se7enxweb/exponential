{* Library tag discount_badge (content.ini [discount_badge]). A discount in percent, such as minus 20 percent, inside a sentence or on a product.
   Commerce family layout (stylesheets/customtags/commerce.css); every value comes escaped from $customtag.
   Override this template per design. *}
<span class="exp-tag exp-tag-discount-badge exp-cm exp-cm--inline" data-exp-tag="discount_badge">{if $customtag.attr.percent|ne( '' )}<span class="exp-cm__percent"><span class="exp-cm__sr">{'Discount:'|i18n( 'design/standard/content/datatype/customtag' )} </span><span aria-hidden="true">&minus;</span>{$customtag.attr.percent}&nbsp;%</span>{/if}</span>{$customtag.assets}
