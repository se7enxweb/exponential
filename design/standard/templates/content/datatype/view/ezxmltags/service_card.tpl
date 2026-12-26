{* Library tag service_card (content.ini [service_card]). A service the business offers, with what it includes, the area served and a link.
   Commerce family layout (stylesheets/customtags/commerce.css); every value comes escaped from $customtag.
   Override this template per design. *}
<article class="exp-tag exp-tag-service-card exp-cm exp-cm--block" data-exp-tag="service_card"{if $customtag.attr.name|ne( '' )} aria-labelledby="{$customtag.id}"{/if}>
{if $customtag.attr.name|ne( '' )}<h3 class="exp-cm__title exp-tag-service-card__title" id="{$customtag.id}">{$customtag.attr.name}</h3>{/if}
{if $customtag.attr.text|ne( '' )}<p class="exp-cm__lead exp-tag-service-card__text">{$customtag.attr.text|nl2br}</p>{/if}
{if $customtag.attr.price|ne( '' )}<p class="exp-cm__price"><data class="exp-cm__amount" value="{$customtag.attr.price}">{$customtag.attr.price}</data> <span class="exp-cm__currency">{$customtag.attr.currency|upcase}</span></p>{/if}
{if $customtag.attr.region|ne( '' )}<dl class="exp-cm__facts">{if $customtag.attr.region|ne( '' )}<div class="exp-cm__fact"><dt>{'Region'|i18n( 'design/standard/content/datatype/customtag' )}</dt><dd>{$customtag.attr.region}</dd></div>{/if}</dl>{/if}
{if $content|trim|ne( '' )}<div class="exp-cm__body">{$content}</div>{/if}
{if $customtag.attr.url|ne( '' )}<p class="exp-cm__actions"><a class="exp-cm__action" href="{$customtag.attr.url}">{if $customtag.attr.label|ne( '' )}{$customtag.attr.label}{else}{'Request this service'|i18n( 'design/standard/content/datatype/customtag' )}{/if}</a></p>{/if}
</article>{$customtag.jsonld}{$customtag.assets}
