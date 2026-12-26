{* Library tag currency_notice (content.ini [currency_notice]). A note that prices are shown in one currency and charged in another.
   Commerce family layout (stylesheets/customtags/commerce.css); every value comes escaped from $customtag.
   Override this template per design. *}
<aside class="exp-tag exp-tag-currency-notice exp-cm exp-cm--block" data-exp-tag="currency_notice" role="note">
{if $content|trim|ne( '' )}<div class="exp-cm__body">{$content}</div>{/if}
</aside>{$customtag.assets}
