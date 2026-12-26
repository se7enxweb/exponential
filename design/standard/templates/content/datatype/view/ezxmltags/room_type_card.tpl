{* Library tag room_type_card (content.ini [room_type_card]). A hotel room with its rate per night, guests and a link to book.
   Commerce family layout (stylesheets/customtags/commerce.css); every value comes escaped from $customtag.
   Override this template per design. *}
<article class="exp-tag exp-tag-room-type-card exp-cm exp-cm--block" data-exp-tag="room_type_card"{if $customtag.attr.name|ne( '' )} aria-labelledby="{$customtag.id}"{/if}>
{if $customtag.attr.image|ne( '' )}<img class="exp-cm__image" src="{$customtag.attr.image}" alt="{$customtag.attr.alt}" loading="lazy" decoding="async">{/if}
{if $customtag.attr.name|ne( '' )}<h3 class="exp-cm__title exp-tag-room-type-card__title" id="{$customtag.id}">{$customtag.attr.name}</h3>{/if}
{if $customtag.attr.price|ne( '' )}<p class="exp-cm__price"><data class="exp-cm__amount" value="{$customtag.attr.price}">{$customtag.attr.price}</data> <span class="exp-cm__currency">{$customtag.attr.currency|upcase}</span></p>{/if}
{if $customtag.attr.guests|ne( '' )}<dl class="exp-cm__facts">{if $customtag.attr.guests|ne( '' )}<div class="exp-cm__fact"><dt>{'Guests'|i18n( 'design/standard/content/datatype/customtag' )}</dt><dd>{$customtag.attr.guests}</dd></div>{/if}</dl>{/if}
{if $content|trim|ne( '' )}<div class="exp-cm__body">{$content}</div>{/if}
{if $customtag.attr.url|ne( '' )}<p class="exp-cm__actions"><a class="exp-cm__action" href="{$customtag.attr.url}">{if $customtag.attr.label|ne( '' )}{$customtag.attr.label}{else}{'Book this room'|i18n( 'design/standard/content/datatype/customtag' )}{/if}</a></p>{/if}
</article>{$customtag.jsonld}{$customtag.assets}
