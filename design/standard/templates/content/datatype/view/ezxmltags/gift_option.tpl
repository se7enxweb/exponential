{* Library tag gift_option (content.ini [gift_option]). A note that an order can be gift wrapped or sent with a message, and what it costs.
   Commerce family layout (stylesheets/customtags/commerce.css); every value comes escaped from $customtag.
   Override this template per design. *}
<aside class="exp-tag exp-tag-gift-option exp-cm exp-cm--block" data-exp-tag="gift_option" role="note">
{if $customtag.attr.fee|ne( '' )}<dl class="exp-cm__facts">{if $customtag.attr.fee|ne( '' )}<div class="exp-cm__fact"><dt>{'Fee'|i18n( 'design/standard/content/datatype/customtag' )}</dt><dd><data class="exp-cm__amount" value="{$customtag.attr.fee}">{$customtag.attr.fee}</data> <span class="exp-cm__currency">{$customtag.attr.currency|upcase}</span></dd></div>{/if}</dl>{/if}
{if $content|trim|ne( '' )}<div class="exp-cm__body">{$content}</div>{/if}
</aside>{$customtag.assets}
