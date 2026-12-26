{* Library tag renewal_reminder (content.ini [renewal_reminder]). A reminder that a subscription or license ends on a date, with a link to renew.
   Commerce family layout (stylesheets/customtags/commerce.css); every value comes escaped from $customtag.
   Override this template per design. *}
<aside class="exp-tag exp-tag-renewal-reminder exp-cm exp-cm--block" data-exp-tag="renewal_reminder" role="note">
{if $customtag.attr.date|ne( '' )}<p class="exp-cm__say">{'Your subscription ends on %1.'|i18n( 'design/standard/content/datatype/customtag', , hash( '%1', $customtag.value.date.timestamp|l10n( 'shortdate' ) ) )}</p>{/if}
{if $content|trim|ne( '' )}<div class="exp-cm__body">{$content}</div>{/if}
{if $customtag.attr.url|ne( '' )}<p class="exp-cm__actions"><a class="exp-cm__action" href="{$customtag.attr.url}">{if $customtag.attr.label|ne( '' )}{$customtag.attr.label}{else}{'Renew now'|i18n( 'design/standard/content/datatype/customtag' )}{/if}</a></p>{/if}
</aside>{$customtag.assets}
