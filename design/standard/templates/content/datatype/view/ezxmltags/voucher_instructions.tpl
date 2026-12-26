{* Library tag voucher_instructions (content.ini [voucher_instructions]). The steps to redeem a voucher or gift card, with its code.
   Commerce family layout (stylesheets/customtags/commerce.css); every value comes escaped from $customtag.
   Override this template per design. *}
<section class="exp-tag exp-tag-voucher-instructions exp-cm exp-cm--block" data-exp-tag="voucher_instructions"{if $customtag.attr.title|ne( '' )} aria-labelledby="{$customtag.id}"{/if}>
{if $customtag.attr.title|ne( '' )}<h3 class="exp-cm__title exp-tag-voucher-instructions__title" id="{$customtag.id}">{$customtag.attr.title}</h3>{/if}
{if $customtag.attr.code|ne( '' )}<p class="exp-cm__code-row"><code class="exp-cm__code" id="{$customtag.id}-code">{$customtag.attr.code}</code> <button type="button" class="exp-cm__copy" data-exp-copy="{$customtag.id}-code" data-exp-copied="{'Code copied'|i18n( 'design/standard/content/datatype/customtag' )}" hidden>{'Copy code'|i18n( 'design/standard/content/datatype/customtag' )}</button><span class="exp-cm__sr" role="status" data-exp-copy-status></span></p>{/if}
{if $customtag.attr.valid_until|ne( '' )}<dl class="exp-cm__facts">{if $customtag.attr.valid_until|ne( '' )}<div class="exp-cm__fact"><dt>{'Valid until'|i18n( 'design/standard/content/datatype/customtag' )}</dt><dd><time datetime="{$customtag.attr.valid_until}">{$customtag.value.valid_until.timestamp|l10n( 'shortdate' )}</time></dd></div>{/if}</dl>{/if}
{if $content|trim|ne( '' )}<div class="exp-cm__body">{$content}</div>{/if}
</section>{$customtag.assets}
