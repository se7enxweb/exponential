{* Library tag price_disclaimer (content.ini [price_disclaimer]). A note that prices may have changed since a date, as used on comparison and affiliate pages.
   Commerce family layout (stylesheets/customtags/commerce.css); every value comes escaped from $customtag.
   Override this template per design. *}
<aside class="exp-tag exp-tag-price-disclaimer exp-cm exp-cm--block" data-exp-tag="price_disclaimer" role="note">
{if $customtag.attr.date|ne( '' )}<p class="exp-cm__say">{'Prices as of %1; they may have changed since.'|i18n( 'design/standard/content/datatype/customtag', , hash( '%1', $customtag.value.date.timestamp|l10n( 'shortdate' ) ) )}</p>{/if}
{if $content|trim|ne( '' )}<div class="exp-cm__body">{$content}</div>{/if}
</aside>{$customtag.assets}
