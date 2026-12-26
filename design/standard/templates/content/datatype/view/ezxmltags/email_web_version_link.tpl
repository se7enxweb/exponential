{* Library tag email_web_version_link (content.ini [email_web_version_link]). The link at the top of a newsletter to its web version.
   Commerce family layout (stylesheets/customtags/commerce.css); every value comes escaped from $customtag.
   Override this template per design. *}
<p class="exp-tag exp-tag-email-web-version-link exp-cm exp-cm--block" data-exp-tag="email_web_version_link">
{if $customtag.attr.url|ne( '' )}<a class="exp-cm__action" href="{$customtag.attr.url}">{if $customtag.attr.label|ne( '' )}{$customtag.attr.label}{else}{'View this e-mail in your browser'|i18n( 'design/standard/content/datatype/customtag' )}{/if}</a>{/if}
</p>{$customtag.assets}
