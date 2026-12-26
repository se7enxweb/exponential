{* Library tag open_house_schedule (content.ini [open_house_schedule]). A viewing date of a property with time, address and a link to register.
   Commerce family layout (stylesheets/customtags/commerce.css); every value comes escaped from $customtag.
   Override this template per design. *}
<aside class="exp-tag exp-tag-open-house-schedule exp-cm exp-cm--block" data-exp-tag="open_house_schedule" role="note"{if $customtag.attr.title|ne( '' )} aria-labelledby="{$customtag.id}"{/if}>
{if $customtag.attr.title|ne( '' )}<h3 class="exp-cm__title exp-tag-open-house-schedule__title" id="{$customtag.id}">{$customtag.attr.title}</h3>{/if}
{if or( $customtag.attr.date|ne( '' ), $customtag.attr.time|ne( '' ), $customtag.attr.address|ne( '' ) )}<dl class="exp-cm__facts">{if $customtag.attr.date|ne( '' )}<div class="exp-cm__fact"><dt>{'Date'|i18n( 'design/standard/content/datatype/customtag' )}</dt><dd><time datetime="{$customtag.attr.date}">{$customtag.value.date.timestamp|l10n( 'shortdate' )}</time></dd></div>{/if}{if $customtag.attr.time|ne( '' )}<div class="exp-cm__fact"><dt>{'Time'|i18n( 'design/standard/content/datatype/customtag' )}</dt><dd>{$customtag.attr.time}</dd></div>{/if}{if $customtag.attr.address|ne( '' )}<div class="exp-cm__fact"><dt>{'Address'|i18n( 'design/standard/content/datatype/customtag' )}</dt><dd>{$customtag.attr.address|nl2br}</dd></div>{/if}</dl>{/if}
{if $content|trim|ne( '' )}<div class="exp-cm__body">{$content}</div>{/if}
{if $customtag.attr.url|ne( '' )}<p class="exp-cm__actions"><a class="exp-cm__action" href="{$customtag.attr.url}">{if $customtag.attr.label|ne( '' )}{$customtag.attr.label}{else}{'Register for the viewing'|i18n( 'design/standard/content/datatype/customtag' )}{/if}</a></p>{/if}
</aside>{$customtag.assets}
