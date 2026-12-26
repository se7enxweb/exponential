{* Library tag store_location (content.ini [store_location]). A store with its address, phone, opening hours and a link to directions.
   Commerce family layout (stylesheets/customtags/commerce.css); every value comes escaped from $customtag.
   Override this template per design. *}
<section class="exp-tag exp-tag-store-location exp-cm exp-cm--block" data-exp-tag="store_location"{if $customtag.attr.name|ne( '' )} aria-labelledby="{$customtag.id}"{/if}>
{if $customtag.attr.name|ne( '' )}<h3 class="exp-cm__title exp-tag-store-location__title" id="{$customtag.id}">{$customtag.attr.name}</h3>{/if}
{if or( $customtag.attr.address|ne( '' ), $customtag.attr.phone|ne( '' ), $customtag.attr.hours|ne( '' ) )}<dl class="exp-cm__facts">{if $customtag.attr.address|ne( '' )}<div class="exp-cm__fact"><dt>{'Address'|i18n( 'design/standard/content/datatype/customtag' )}</dt><dd>{$customtag.attr.address|nl2br}</dd></div>{/if}{if $customtag.attr.phone|ne( '' )}<div class="exp-cm__fact"><dt>{'Phone number'|i18n( 'design/standard/content/datatype/customtag' )}</dt><dd><a href="tel:{$customtag.attr.phone}">{$customtag.attr.phone}</a></dd></div>{/if}{if $customtag.attr.hours|ne( '' )}<div class="exp-cm__fact"><dt>{'Opening hours'|i18n( 'design/standard/content/datatype/customtag' )}</dt><dd>{$customtag.attr.hours|nl2br}</dd></div>{/if}</dl>{/if}
{if $content|trim|ne( '' )}<div class="exp-cm__body">{$content}</div>{/if}
{if $customtag.attr.url|ne( '' )}<p class="exp-cm__actions"><a class="exp-cm__action" href="{$customtag.attr.url}">{if $customtag.attr.label|ne( '' )}{$customtag.attr.label}{else}{'Get directions'|i18n( 'design/standard/content/datatype/customtag' )}{/if}</a></p>{/if}
</section>{$customtag.jsonld}{$customtag.assets}
