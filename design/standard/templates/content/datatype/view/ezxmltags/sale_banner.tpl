{* Library tag sale_banner (content.ini [sale_banner]). A banner for a sale with its discount, end date and a link to the offers.
   Commerce family layout (stylesheets/customtags/commerce.css); every value comes escaped from $customtag.
   Override this template per design. *}
<section class="exp-tag exp-tag-sale-banner exp-cm exp-cm--block exp-tag-sale-banner--{$customtag.attr.color} exp-cm--{$customtag.attr.color}" data-exp-tag="sale_banner"{if $customtag.attr.headline|ne( '' )} aria-labelledby="{$customtag.id}"{/if}>
{if $customtag.attr.image|ne( '' )}<img class="exp-cm__image" src="{$customtag.attr.image}" alt="{$customtag.attr.alt}" loading="lazy" decoding="async">{/if}
{if $customtag.attr.headline|ne( '' )}<h3 class="exp-cm__title exp-tag-sale-banner__title" id="{$customtag.id}">{$customtag.attr.headline}</h3>{/if}
{if $customtag.attr.subtitle|ne( '' )}<p class="exp-cm__lead exp-tag-sale-banner__subtitle">{$customtag.attr.subtitle}</p>{/if}
{if $customtag.attr.percent|ne( '' )}<p class="exp-cm__percent"><span class="exp-cm__sr">{'Discount:'|i18n( 'design/standard/content/datatype/customtag' )} </span><span aria-hidden="true">&minus;</span>{$customtag.attr.percent}&nbsp;%</p>{/if}
{if $customtag.attr.deadline|ne( '' )}<p class="exp-cm__countdown">{'Ends on'|i18n( 'design/standard/content/datatype/customtag' )} <time datetime="{$customtag.attr.deadline}">{$customtag.value.deadline.timestamp|l10n( 'shortdate' )}</time> <span class="exp-cm__remaining" data-exp-countdown="{$customtag.attr.deadline}" data-exp-left="{'%d days, %h hours and %m minutes left'|i18n( 'design/standard/content/datatype/customtag' )}" data-exp-ended="{'This offer has ended.'|i18n( 'design/standard/content/datatype/customtag' )}"></span></p>{/if}
{if $content|trim|ne( '' )}<div class="exp-cm__body">{$content}</div>{/if}
{if $customtag.attr.url|ne( '' )}<p class="exp-cm__actions"><a class="exp-cm__action" href="{$customtag.attr.url}">{if $customtag.attr.label|ne( '' )}{$customtag.attr.label}{else}{'See the offers'|i18n( 'design/standard/content/datatype/customtag' )}{/if}</a></p>{/if}
</section>{$customtag.assets}
