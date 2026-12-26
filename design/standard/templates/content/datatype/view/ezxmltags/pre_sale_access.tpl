{* Library tag pre_sale_access (content.ini [pre_sale_access]). Early access to a sale or tickets for members, with the start date and an access code.
   Commerce family layout (stylesheets/customtags/commerce.css); every value comes escaped from $customtag.
   Override this template per design. *}
<aside class="exp-tag exp-tag-pre-sale-access exp-cm exp-cm--block" data-exp-tag="pre_sale_access" role="note"{if $customtag.attr.title|ne( '' )} aria-labelledby="{$customtag.id}"{/if}>
{if $customtag.attr.title|ne( '' )}<h3 class="exp-cm__title exp-tag-pre-sale-access__title" id="{$customtag.id}">{$customtag.attr.title}</h3>{/if}
{if $customtag.attr.date|ne( '' )}<p class="exp-cm__say">{'Pre-sale starts on %1'|i18n( 'design/standard/content/datatype/customtag', , hash( '%1', $customtag.value.date.timestamp|l10n( 'shortdate' ) ) )}</p>{/if}
{if $customtag.attr.code|ne( '' )}<p class="exp-cm__code-row"><code class="exp-cm__code" id="{$customtag.id}-code">{$customtag.attr.code}</code> <button type="button" class="exp-cm__copy" data-exp-copy="{$customtag.id}-code" data-exp-copied="{'Code copied'|i18n( 'design/standard/content/datatype/customtag' )}" hidden>{'Copy code'|i18n( 'design/standard/content/datatype/customtag' )}</button><span class="exp-cm__sr" role="status" data-exp-copy-status></span></p>{/if}
{if $content|trim|ne( '' )}<div class="exp-cm__body">{$content}</div>{/if}
{if $customtag.attr.url|ne( '' )}<p class="exp-cm__actions"><a class="exp-cm__action" href="{$customtag.attr.url}">{if $customtag.attr.label|ne( '' )}{$customtag.attr.label}{else}{'Shop early'|i18n( 'design/standard/content/datatype/customtag' )}{/if}</a></p>{/if}
</aside>{$customtag.assets}
