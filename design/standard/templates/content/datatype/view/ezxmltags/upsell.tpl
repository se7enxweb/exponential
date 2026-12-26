{* Library tag upsell (content.ini [upsell]). A better version of a product or plan offered as an upgrade.
   Commerce family layout (stylesheets/customtags/commerce.css); every value comes escaped from $customtag.
   Override this template per design. *}
<aside class="exp-tag exp-tag-upsell exp-cm exp-cm--block" data-exp-tag="upsell" role="note"{if $customtag.attr.title|ne( '' )} aria-labelledby="{$customtag.id}"{/if}>
{if $customtag.attr.title|ne( '' )}<h3 class="exp-cm__title exp-tag-upsell__title" id="{$customtag.id}">{$customtag.attr.title}</h3>{/if}
{if $customtag.attr.text|ne( '' )}<p class="exp-cm__lead exp-tag-upsell__text">{$customtag.attr.text|nl2br}</p>{/if}
{if $customtag.attr.price|ne( '' )}<p class="exp-cm__price"><data class="exp-cm__amount" value="{$customtag.attr.price}">{$customtag.attr.price}</data> <span class="exp-cm__currency">{$customtag.attr.currency|upcase}</span></p>{/if}
{if $content|trim|ne( '' )}<div class="exp-cm__body">{$content}</div>{/if}
{if $customtag.attr.url|ne( '' )}<p class="exp-cm__actions"><a class="exp-cm__action" href="{$customtag.attr.url}">{if $customtag.attr.label|ne( '' )}{$customtag.attr.label}{else}{'Upgrade now'|i18n( 'design/standard/content/datatype/customtag' )}{/if}</a></p>{/if}
</aside>{$customtag.assets}
