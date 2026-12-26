{* Library tag marketplace_notice (content.ini [marketplace_notice]). A notice that an item is sold and shipped by another seller, not by the shop itself.
   Commerce family layout (stylesheets/customtags/commerce.css); every value comes escaped from $customtag.
   Override this template per design. *}
<aside class="exp-tag exp-tag-marketplace-notice exp-cm exp-cm--block" data-exp-tag="marketplace_notice" role="note">
{if $customtag.attr.merchant|ne( '' )}<p class="exp-cm__say">{'Sold and shipped by %1'|i18n( 'design/standard/content/datatype/customtag', , hash( '%1', $customtag.attr.merchant ) )}</p>{/if}
{if $content|trim|ne( '' )}<div class="exp-cm__body">{$content}</div>{/if}
{if $customtag.attr.url|ne( '' )}<p class="exp-cm__actions"><a class="exp-cm__action" href="{$customtag.attr.url}">{'Learn more'|i18n( 'design/standard/content/datatype/customtag' )}</a></p>{/if}
</aside>{$customtag.assets}
