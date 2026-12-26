{* Library tag marketing_consent_notice (content.ini [marketing_consent_notice]). The consent text next to a sign-up form: what the reader agrees to and how to withdraw consent.
   Commerce family layout (stylesheets/customtags/commerce.css); every value comes escaped from $customtag.
   Override this template per design. *}
<aside class="exp-tag exp-tag-marketing-consent-notice exp-cm exp-cm--block" data-exp-tag="marketing_consent_notice" role="note">
{if true()}<p class="exp-cm__say">{'You can withdraw your consent at any time.'|i18n( 'design/standard/content/datatype/customtag' )}</p>{/if}
{if $content|trim|ne( '' )}<div class="exp-cm__body">{$content}</div>{/if}
{if $customtag.attr.info_url|ne( '' )}<p class="exp-cm__links">{if $customtag.attr.info_url|ne( '' )}<a class="exp-cm__link" href="{$customtag.attr.info_url}">{'More information'|i18n( 'design/standard/content/datatype/customtag' )}</a> {/if}</p>{/if}
</aside>{$customtag.assets}
