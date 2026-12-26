{* Library tag sender_address (content.ini [sender_address]). The postal address of the sender that marketing e-mails must show.
   Commerce family layout (stylesheets/customtags/commerce.css); every value comes escaped from $customtag.
   Override this template per design. *}
<div class="exp-tag exp-tag-sender-address exp-cm exp-cm--block" data-exp-tag="sender_address">
{if $customtag.attr.company|ne( '' )}<p class="exp-cm__attribution">{if $customtag.attr.company|ne( '' )}<span class="exp-cm__author">{$customtag.attr.company}</span>{/if}</p>{/if}
{if $customtag.attr.address|ne( '' )}<dl class="exp-cm__facts">{if $customtag.attr.address|ne( '' )}<div class="exp-cm__fact"><dt>{'Address'|i18n( 'design/standard/content/datatype/customtag' )}</dt><dd>{$customtag.attr.address|nl2br}</dd></div>{/if}</dl>{/if}
</div>{$customtag.assets}
