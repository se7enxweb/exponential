{* Library tag order_tracking_link (content.ini [order_tracking_link]). A link to track an order or parcel.
   Commerce family layout (stylesheets/customtags/commerce.css); every value comes escaped from $customtag.
   Override this template per design. *}
<p class="exp-tag exp-tag-order-tracking-link exp-cm exp-cm--block" data-exp-tag="order_tracking_link">
{if $customtag.attr.url|ne( '' )}<a class="exp-cm__action" href="{$customtag.attr.url}">{if $customtag.attr.label|ne( '' )}{$customtag.attr.label}{else}{'Track your order'|i18n( 'design/standard/content/datatype/customtag' )}{/if}</a>{/if}
</p>{$customtag.assets}
