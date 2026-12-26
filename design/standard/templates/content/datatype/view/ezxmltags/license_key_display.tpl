{* Library tag license_key_display (content.ini [license_key_display]). A software license key the customer can copy, with the product and version.
   Commerce family layout (stylesheets/customtags/commerce.css); every value comes escaped from $customtag.
   Override this template per design. *}
<aside class="exp-tag exp-tag-license-key-display exp-cm exp-cm--block" data-exp-tag="license_key_display" role="note"{if $customtag.attr.name|ne( '' )} aria-labelledby="{$customtag.id}"{/if}>
{if $customtag.attr.name|ne( '' )}<h3 class="exp-cm__title exp-tag-license-key-display__title" id="{$customtag.id}">{$customtag.attr.name}</h3>{/if}
{if $customtag.attr.code|ne( '' )}<p class="exp-cm__code-row"><code class="exp-cm__code" id="{$customtag.id}-code">{$customtag.attr.code}</code> <button type="button" class="exp-cm__copy" data-exp-copy="{$customtag.id}-code" data-exp-copied="{'Code copied'|i18n( 'design/standard/content/datatype/customtag' )}" hidden>{'Copy code'|i18n( 'design/standard/content/datatype/customtag' )}</button><span class="exp-cm__sr" role="status" data-exp-copy-status></span></p>{/if}
{if $customtag.attr.version|ne( '' )}<dl class="exp-cm__facts">{if $customtag.attr.version|ne( '' )}<div class="exp-cm__fact"><dt>{'Version'|i18n( 'design/standard/content/datatype/customtag' )}</dt><dd>{$customtag.attr.version}</dd></div>{/if}</dl>{/if}
</aside>{$customtag.assets}
