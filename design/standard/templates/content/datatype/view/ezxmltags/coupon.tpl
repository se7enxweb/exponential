{* Library tag coupon (content.ini [coupon]). A discount code the reader can copy, with what it gives and until when it is valid.
   Commerce family layout (stylesheets/customtags/commerce.css); every value comes escaped from $customtag.
   Override this template per design. *}
<aside class="exp-tag exp-tag-coupon exp-cm exp-cm--block" data-exp-tag="coupon" role="note"{if $customtag.attr.title|ne( '' )} aria-labelledby="{$customtag.id}"{/if}>
{if $customtag.attr.title|ne( '' )}<h3 class="exp-cm__title exp-tag-coupon__title" id="{$customtag.id}">{$customtag.attr.title}</h3>{/if}
{if $customtag.attr.percent|ne( '' )}<p class="exp-cm__percent"><span class="exp-cm__sr">{'Discount:'|i18n( 'design/standard/content/datatype/customtag' )} </span><span aria-hidden="true">&minus;</span>{$customtag.attr.percent}&nbsp;%</p>{/if}
{if $customtag.attr.code|ne( '' )}<p class="exp-cm__code-row"><code class="exp-cm__code" id="{$customtag.id}-code">{$customtag.attr.code}</code> <button type="button" class="exp-cm__copy" data-exp-copy="{$customtag.id}-code" data-exp-copied="{'Code copied'|i18n( 'design/standard/content/datatype/customtag' )}" hidden>{'Copy code'|i18n( 'design/standard/content/datatype/customtag' )}</button><span class="exp-cm__sr" role="status" data-exp-copy-status></span></p>{/if}
{if $customtag.attr.valid_until|ne( '' )}<dl class="exp-cm__facts">{if $customtag.attr.valid_until|ne( '' )}<div class="exp-cm__fact"><dt>{'Valid until'|i18n( 'design/standard/content/datatype/customtag' )}</dt><dd><time datetime="{$customtag.attr.valid_until}">{$customtag.value.valid_until.timestamp|l10n( 'shortdate' )}</time></dd></div>{/if}</dl>{/if}
{if $content|trim|ne( '' )}<div class="exp-cm__body">{$content}</div>{/if}
{if $customtag.attr.terms_url|ne( '' )}<p class="exp-cm__links">{if $customtag.attr.terms_url|ne( '' )}<a class="exp-cm__link" href="{$customtag.attr.terms_url}">{'Terms and conditions'|i18n( 'design/standard/content/datatype/customtag' )}</a> {/if}</p>{/if}
{if $customtag.attr.url|ne( '' )}<p class="exp-cm__actions"><a class="exp-cm__action" href="{$customtag.attr.url}">{if $customtag.attr.label|ne( '' )}{$customtag.attr.label}{else}{'Shop now'|i18n( 'design/standard/content/datatype/customtag' )}{/if}</a></p>{/if}
</aside>{$customtag.assets}
