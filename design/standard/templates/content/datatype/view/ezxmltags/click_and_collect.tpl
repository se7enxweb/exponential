{* Library tag click_and_collect (content.ini [click_and_collect]). Ordering online and collecting in a store, with how soon the order is ready.
   Commerce family layout (stylesheets/customtags/commerce.css); every value comes escaped from $customtag.
   Override this template per design. *}
<aside class="exp-tag exp-tag-click-and-collect exp-cm exp-cm--block" data-exp-tag="click_and_collect" role="note"{if $customtag.attr.title|ne( '' )} aria-labelledby="{$customtag.id}"{/if}>
{if $customtag.attr.title|ne( '' )}<h3 class="exp-cm__title exp-tag-click-and-collect__title" id="{$customtag.id}">{$customtag.attr.title}</h3>{/if}
{if or( $customtag.attr.store|ne( '' ), $customtag.attr.ready_in|ne( '' ) )}<dl class="exp-cm__facts">{if $customtag.attr.store|ne( '' )}<div class="exp-cm__fact"><dt>{'Store'|i18n( 'design/standard/content/datatype/customtag' )}</dt><dd>{$customtag.attr.store}</dd></div>{/if}{if $customtag.attr.ready_in|ne( '' )}<div class="exp-cm__fact"><dt>{'Ready for pickup in'|i18n( 'design/standard/content/datatype/customtag' )}</dt><dd>{$customtag.attr.ready_in}</dd></div>{/if}</dl>{/if}
{if $content|trim|ne( '' )}<div class="exp-cm__body">{$content}</div>{/if}
{if $customtag.attr.url|ne( '' )}<p class="exp-cm__actions"><a class="exp-cm__action" href="{$customtag.attr.url}">{if $customtag.attr.label|ne( '' )}{$customtag.attr.label}{else}{'Find a store'|i18n( 'design/standard/content/datatype/customtag' )}{/if}</a></p>{/if}
</aside>{$customtag.assets}
