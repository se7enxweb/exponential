{* Library tag embargo_notice (content.ini [embargo_notice]). A notice that a press release may not be published before a date.
   Commerce family layout (stylesheets/customtags/commerce.css); every value comes escaped from $customtag.
   Override this template per design. *}
<aside class="exp-tag exp-tag-embargo-notice exp-cm exp-cm--block" data-exp-tag="embargo_notice" role="note">
{if $customtag.attr.date|ne( '' )}<p class="exp-cm__say">{'Embargoed until %1'|i18n( 'design/standard/content/datatype/customtag', , hash( '%1', $customtag.value.date.timestamp|l10n( 'shortdate' ) ) )}</p>{/if}
{if $customtag.attr.time|ne( '' )}<dl class="exp-cm__facts">{if $customtag.attr.time|ne( '' )}<div class="exp-cm__fact"><dt>{'Time'|i18n( 'design/standard/content/datatype/customtag' )}</dt><dd>{$customtag.attr.time}</dd></div>{/if}</dl>{/if}
{if $content|trim|ne( '' )}<div class="exp-cm__body">{$content}</div>{/if}
</aside>{$customtag.assets}
