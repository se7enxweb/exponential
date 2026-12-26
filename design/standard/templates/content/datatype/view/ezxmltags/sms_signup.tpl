{* Library tag sms_signup (content.ini [sms_signup]). How to sign up for text message offers: the keyword to send and the short number.
   Commerce family layout (stylesheets/customtags/commerce.css); every value comes escaped from $customtag.
   Override this template per design. *}
<aside class="exp-tag exp-tag-sms-signup exp-cm exp-cm--block" data-exp-tag="sms_signup" role="note">
{if and( $customtag.attr.keyword|ne( '' ), $customtag.attr.short_code|ne( '' ) )}<p class="exp-cm__say">{'Text %1 to %2'|i18n( 'design/standard/content/datatype/customtag', , hash( '%1', $customtag.attr.keyword, '%2', $customtag.attr.short_code ) )}</p>{/if}
{if $content|trim|ne( '' )}<div class="exp-cm__body">{$content}</div>{/if}
{if $customtag.attr.terms_url|ne( '' )}<p class="exp-cm__links">{if $customtag.attr.terms_url|ne( '' )}<a class="exp-cm__link" href="{$customtag.attr.terms_url}">{'Terms and conditions'|i18n( 'design/standard/content/datatype/customtag' )}</a> {/if}</p>{/if}
</aside>{$customtag.assets}
