{* Library tag auction_lot (content.ini [auction_lot]). An item at auction with its current bid, number of bids and the time left.
   Commerce family layout (stylesheets/customtags/commerce.css); every value comes escaped from $customtag.
   Override this template per design. *}
<article class="exp-tag exp-tag-auction-lot exp-cm exp-cm--block" data-exp-tag="auction_lot"{if $customtag.attr.title|ne( '' )} aria-labelledby="{$customtag.id}"{/if}>
{if $customtag.attr.image|ne( '' )}<img class="exp-cm__image" src="{$customtag.attr.image}" alt="{$customtag.attr.alt}" loading="lazy" decoding="async">{/if}
{if $customtag.attr.title|ne( '' )}<h3 class="exp-cm__title exp-tag-auction-lot__title" id="{$customtag.id}">{$customtag.attr.title}</h3>{/if}
{if $customtag.attr.current_bid|ne( '' )}<p class="exp-cm__price"><span class="exp-cm__price-label">{'Current bid:'|i18n( 'design/standard/content/datatype/customtag' )}</span> <data class="exp-cm__amount" value="{$customtag.attr.current_bid}">{$customtag.attr.current_bid}</data> <span class="exp-cm__currency">{$customtag.attr.currency|upcase}</span></p>{/if}
{if $customtag.attr.deadline|ne( '' )}<p class="exp-cm__countdown">{'Ends on'|i18n( 'design/standard/content/datatype/customtag' )} <time datetime="{$customtag.attr.deadline}">{$customtag.value.deadline.timestamp|l10n( 'shortdate' )}</time> <span class="exp-cm__remaining" data-exp-countdown="{$customtag.attr.deadline}" data-exp-left="{'%d days, %h hours and %m minutes left'|i18n( 'design/standard/content/datatype/customtag' )}" data-exp-ended="{'This offer has ended.'|i18n( 'design/standard/content/datatype/customtag' )}"></span></p>{/if}
{if $customtag.attr.bids|ne( '' )}<dl class="exp-cm__facts">{if $customtag.attr.bids|ne( '' )}<div class="exp-cm__fact"><dt>{'Bids'|i18n( 'design/standard/content/datatype/customtag' )}</dt><dd>{$customtag.attr.bids}</dd></div>{/if}</dl>{/if}
{if $content|trim|ne( '' )}<div class="exp-cm__body">{$content}</div>{/if}
{if $customtag.attr.url|ne( '' )}<p class="exp-cm__actions"><a class="exp-cm__action" href="{$customtag.attr.url}">{if $customtag.attr.label|ne( '' )}{$customtag.attr.label}{else}{'Place a bid'|i18n( 'design/standard/content/datatype/customtag' )}{/if}</a></p>{/if}
</article>{$customtag.assets}
