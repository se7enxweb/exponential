{* Library tag free_shipping_bar (content.ini [free_shipping_bar]). A bar that tells the reader shipping is free from a given order value.
   Commerce family layout (stylesheets/customtags/commerce.css); every value comes escaped from $customtag.
   Override this template per design. *}
<aside class="exp-tag exp-tag-free-shipping-bar exp-cm exp-cm--block" data-exp-tag="free_shipping_bar" role="note">
{if $customtag.attr.free_from|ne( '' )}<p class="exp-cm__say">{'Free shipping on orders from %1'|i18n( 'design/standard/content/datatype/customtag', , hash( '%1', concat( $customtag.attr.free_from, ' ', $customtag.attr.currency|upcase ) ) )}</p>{/if}
{if $customtag.attr.region|ne( '' )}<dl class="exp-cm__facts">{if $customtag.attr.region|ne( '' )}<div class="exp-cm__fact"><dt>{'Region'|i18n( 'design/standard/content/datatype/customtag' )}</dt><dd>{$customtag.attr.region}</dd></div>{/if}</dl>{/if}
{if $content|trim|ne( '' )}<div class="exp-cm__body">{$content}</div>{/if}
{if $customtag.attr.info_url|ne( '' )}<p class="exp-cm__links">{if $customtag.attr.info_url|ne( '' )}<a class="exp-cm__link" href="{$customtag.attr.info_url}">{'More information'|i18n( 'design/standard/content/datatype/customtag' )}</a> {/if}</p>{/if}
</aside>{$customtag.assets}
