{* Library tag travel_package (content.ini [travel_package]). A trip with destination, nights, start date, price and a link to book.
   Commerce family layout (stylesheets/customtags/commerce.css); every value comes escaped from $customtag.
   Override this template per design. *}
<article class="exp-tag exp-tag-travel-package exp-cm exp-cm--block" data-exp-tag="travel_package"{if $customtag.attr.destination|ne( '' )} aria-labelledby="{$customtag.id}"{/if}>
{if $customtag.attr.image|ne( '' )}<img class="exp-cm__image" src="{$customtag.attr.image}" alt="{$customtag.attr.alt}" loading="lazy" decoding="async">{/if}
{if $customtag.attr.destination|ne( '' )}<h3 class="exp-cm__title exp-tag-travel-package__title" id="{$customtag.id}">{$customtag.attr.destination}</h3>{/if}
{if $customtag.attr.price|ne( '' )}<p class="exp-cm__price"><data class="exp-cm__amount" value="{$customtag.attr.price}">{$customtag.attr.price}</data> <span class="exp-cm__currency">{$customtag.attr.currency|upcase}</span></p>{/if}
{if or( $customtag.attr.nights|ne( '' ), $customtag.attr.start|ne( '' ) )}<dl class="exp-cm__facts">{if $customtag.attr.nights|ne( '' )}<div class="exp-cm__fact"><dt>{'Nights'|i18n( 'design/standard/content/datatype/customtag' )}</dt><dd>{$customtag.attr.nights}</dd></div>{/if}{if $customtag.attr.start|ne( '' )}<div class="exp-cm__fact"><dt>{'Start'|i18n( 'design/standard/content/datatype/customtag' )}</dt><dd><time datetime="{$customtag.attr.start}">{$customtag.value.start.timestamp|l10n( 'shortdate' )}</time></dd></div>{/if}</dl>{/if}
{if $content|trim|ne( '' )}<div class="exp-cm__body">{$content}</div>{/if}
{if $customtag.attr.url|ne( '' )}<p class="exp-cm__actions"><a class="exp-cm__action" href="{$customtag.attr.url}">{if $customtag.attr.label|ne( '' )}{$customtag.attr.label}{else}{'Book the trip'|i18n( 'design/standard/content/datatype/customtag' )}{/if}</a></p>{/if}
</article>{$customtag.jsonld}{$customtag.assets}
