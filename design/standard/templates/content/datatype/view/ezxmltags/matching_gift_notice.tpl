{* Library tag matching_gift_notice (content.ini [matching_gift_notice]). A campaign in which a sponsor doubles every donation until a date or amount.
   Commerce family layout (stylesheets/customtags/commerce.css); every value comes escaped from $customtag.
   Override this template per design. *}
<section class="exp-tag exp-tag-matching-gift-notice exp-cm exp-cm--block" data-exp-tag="matching_gift_notice"{if $customtag.attr.title|ne( '' )} aria-labelledby="{$customtag.id}"{/if}>
{if $customtag.attr.title|ne( '' )}<h3 class="exp-cm__title exp-tag-matching-gift-notice__title" id="{$customtag.id}">{$customtag.attr.title}</h3>{/if}
{if $customtag.attr.deadline|ne( '' )}<p class="exp-cm__countdown">{'Ends on'|i18n( 'design/standard/content/datatype/customtag' )} <time datetime="{$customtag.attr.deadline}">{$customtag.value.deadline.timestamp|l10n( 'shortdate' )}</time> <span class="exp-cm__remaining" data-exp-countdown="{$customtag.attr.deadline}" data-exp-left="{'%d days, %h hours and %m minutes left'|i18n( 'design/standard/content/datatype/customtag' )}" data-exp-ended="{'This offer has ended.'|i18n( 'design/standard/content/datatype/customtag' )}"></span></p>{/if}
{if $customtag.attr.amount|ne( '' )}<dl class="exp-cm__facts">{if $customtag.attr.amount|ne( '' )}<div class="exp-cm__fact"><dt>{'Amount'|i18n( 'design/standard/content/datatype/customtag' )}</dt><dd><data class="exp-cm__amount" value="{$customtag.attr.amount}">{$customtag.attr.amount}</data> <span class="exp-cm__currency">{$customtag.attr.currency|upcase}</span></dd></div>{/if}</dl>{/if}
{if $content|trim|ne( '' )}<div class="exp-cm__body">{$content}</div>{/if}
{if $customtag.attr.url|ne( '' )}<p class="exp-cm__actions"><a class="exp-cm__action" href="{$customtag.attr.url}">{if $customtag.attr.label|ne( '' )}{$customtag.attr.label}{else}{'Double my donation'|i18n( 'design/standard/content/datatype/customtag' )}{/if}</a></p>{/if}
</section>{$customtag.assets}
