{* Library tag holiday_closure_notice (content.ini [holiday_closure_notice]). A notice that the shop or store is closed from one date to another.
   Commerce family layout (stylesheets/customtags/commerce.css); every value comes escaped from $customtag.
   Override this template per design. *}
<aside class="exp-tag exp-tag-holiday-closure-notice exp-cm exp-cm--block" data-exp-tag="holiday_closure_notice" role="note">
{if and( $customtag.attr.start|ne( '' ), $customtag.attr.end|ne( '' ) )}<p class="exp-cm__say">{'Closed from %1 to %2.'|i18n( 'design/standard/content/datatype/customtag', , hash( '%1', $customtag.value.start.timestamp|l10n( 'shortdate' ), '%2', $customtag.value.end.timestamp|l10n( 'shortdate' ) ) )}</p>{/if}
{if $content|trim|ne( '' )}<div class="exp-cm__body">{$content}</div>{/if}
</aside>{$customtag.assets}
