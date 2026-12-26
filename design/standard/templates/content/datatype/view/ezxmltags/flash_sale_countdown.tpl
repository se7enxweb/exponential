{* Library tag flash_sale_countdown (content.ini [flash_sale_countdown]). The time left until a sale ends, with the end date shown without JavaScript.
   Commerce family layout (stylesheets/customtags/commerce.css); every value comes escaped from $customtag.
   Override this template per design. *}
<aside class="exp-tag exp-tag-flash-sale-countdown exp-cm exp-cm--block" data-exp-tag="flash_sale_countdown" role="note"{if $customtag.attr.title|ne( '' )} aria-labelledby="{$customtag.id}"{/if}>
{if $customtag.attr.title|ne( '' )}<h3 class="exp-cm__title exp-tag-flash-sale-countdown__title" id="{$customtag.id}">{$customtag.attr.title}</h3>{/if}
{if $customtag.attr.deadline|ne( '' )}<p class="exp-cm__countdown">{'Ends on'|i18n( 'design/standard/content/datatype/customtag' )} <time datetime="{$customtag.attr.deadline}">{$customtag.value.deadline.timestamp|l10n( 'shortdate' )}</time> <span class="exp-cm__remaining" data-exp-countdown="{$customtag.attr.deadline}" data-exp-left="{'%d days, %h hours and %m minutes left'|i18n( 'design/standard/content/datatype/customtag' )}" data-exp-ended="{'This offer has ended.'|i18n( 'design/standard/content/datatype/customtag' )}"></span></p>{/if}
{if $content|trim|ne( '' )}<div class="exp-cm__body">{$content}</div>{/if}
{if $customtag.attr.url|ne( '' )}<p class="exp-cm__actions"><a class="exp-cm__action" href="{$customtag.attr.url}">{if $customtag.attr.label|ne( '' )}{$customtag.attr.label}{else}{'Shop the sale'|i18n( 'design/standard/content/datatype/customtag' )}{/if}</a></p>{/if}
</aside>{$customtag.assets}
