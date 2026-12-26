{* Library tag limited_edition (content.ini [limited_edition]). A product made in a limited number, with the edition size and the items left.
   Commerce family layout (stylesheets/customtags/commerce.css); every value comes escaped from $customtag.
   Override this template per design. *}
<aside class="exp-tag exp-tag-limited-edition exp-cm exp-cm--block" data-exp-tag="limited_edition" role="note"{if $customtag.attr.title|ne( '' )} aria-labelledby="{$customtag.id}"{/if}>
{if $customtag.attr.title|ne( '' )}<h3 class="exp-cm__title exp-tag-limited-edition__title" id="{$customtag.id}">{$customtag.attr.title}</h3>{/if}
{if $customtag.attr.total|ne( '' )}<p class="exp-cm__say">{'Limited to %1 pieces'|i18n( 'design/standard/content/datatype/customtag', , hash( '%1', $customtag.attr.total ) )}</p>{/if}
{if $customtag.attr.stock|ne( '' )}<dl class="exp-cm__facts">{if $customtag.attr.stock|ne( '' )}<div class="exp-cm__fact"><dt>{'Items left'|i18n( 'design/standard/content/datatype/customtag' )}</dt><dd>{$customtag.attr.stock}</dd></div>{/if}</dl>{/if}
{if $content|trim|ne( '' )}<div class="exp-cm__body">{$content}</div>{/if}
{if $customtag.attr.url|ne( '' )}<p class="exp-cm__actions"><a class="exp-cm__action" href="{$customtag.attr.url}">{if $customtag.attr.label|ne( '' )}{$customtag.attr.label}{else}{'Secure yours'|i18n( 'design/standard/content/datatype/customtag' )}{/if}</a></p>{/if}
</aside>{$customtag.assets}
