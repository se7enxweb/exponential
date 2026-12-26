{* Library tag check_in_times (content.ini [check_in_times]). When guests can check in and must check out.
   Commerce family layout (stylesheets/customtags/commerce.css); every value comes escaped from $customtag.
   Override this template per design. *}
<aside class="exp-tag exp-tag-check-in-times exp-cm exp-cm--block" data-exp-tag="check_in_times" role="note">
{if or( $customtag.attr.check_in|ne( '' ), $customtag.attr.check_out|ne( '' ) )}<dl class="exp-cm__facts">{if $customtag.attr.check_in|ne( '' )}<div class="exp-cm__fact"><dt>{'Check-in from'|i18n( 'design/standard/content/datatype/customtag' )}</dt><dd>{$customtag.attr.check_in}</dd></div>{/if}{if $customtag.attr.check_out|ne( '' )}<div class="exp-cm__fact"><dt>{'Check-out until'|i18n( 'design/standard/content/datatype/customtag' )}</dt><dd>{$customtag.attr.check_out}</dd></div>{/if}</dl>{/if}
{if $content|trim|ne( '' )}<div class="exp-cm__body">{$content}</div>{/if}
</aside>{$customtag.assets}
