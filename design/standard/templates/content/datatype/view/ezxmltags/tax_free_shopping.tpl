{* Library tag tax_free_shopping (content.ini [tax_free_shopping]). A note that travellers from outside a country can get the VAT refunded, with a link to the conditions.
   Commerce family layout (stylesheets/customtags/commerce.css); every value comes escaped from $customtag.
   Override this template per design. *}
<aside class="exp-tag exp-tag-tax-free-shopping exp-cm exp-cm--block" data-exp-tag="tax_free_shopping" role="note">
{if $customtag.attr.minimum|ne( '' )}<dl class="exp-cm__facts">{if $customtag.attr.minimum|ne( '' )}<div class="exp-cm__fact"><dt>{'Minimum order value'|i18n( 'design/standard/content/datatype/customtag' )}</dt><dd><data class="exp-cm__amount" value="{$customtag.attr.minimum}">{$customtag.attr.minimum}</data> <span class="exp-cm__currency">{$customtag.attr.currency|upcase}</span></dd></div>{/if}</dl>{/if}
{if $content|trim|ne( '' )}<div class="exp-cm__body">{$content}</div>{/if}
{if $customtag.attr.info_url|ne( '' )}<p class="exp-cm__links">{if $customtag.attr.info_url|ne( '' )}<a class="exp-cm__link" href="{$customtag.attr.info_url}">{'More information'|i18n( 'design/standard/content/datatype/customtag' )}</a> {/if}</p>{/if}
</aside>{$customtag.assets}
