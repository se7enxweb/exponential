{* Library tag secure_checkout_note (content.ini [secure_checkout_note]). A short note that ordering and payment are encrypted and safe, with a link to the details.
   Commerce family layout (stylesheets/customtags/commerce.css); every value comes escaped from $customtag.
   Override this template per design. *}
<aside class="exp-tag exp-tag-secure-checkout-note exp-cm exp-cm--block" data-exp-tag="secure_checkout_note" role="note">
{if true()}<p class="exp-cm__say">{'Your order and payment are sent encrypted.'|i18n( 'design/standard/content/datatype/customtag' )}</p>{/if}
{if $content|trim|ne( '' )}<div class="exp-cm__body">{$content}</div>{/if}
{if $customtag.attr.info_url|ne( '' )}<p class="exp-cm__links">{if $customtag.attr.info_url|ne( '' )}<a class="exp-cm__link" href="{$customtag.attr.info_url}">{'More information'|i18n( 'design/standard/content/datatype/customtag' )}</a> {/if}</p>{/if}
</aside>{$customtag.assets}
