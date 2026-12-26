{* Library tag product_safety_notice (content.ini [product_safety_notice]). The manufacturer, its address and contact, and the safety warnings of a product, as EU product safety rules require.
   Commerce family layout (stylesheets/customtags/commerce.css); every value comes escaped from $customtag.
   Override this template per design. *}
<section class="exp-tag exp-tag-product-safety-notice exp-cm exp-cm--block" data-exp-tag="product_safety_notice"{if $customtag.attr.title|ne( '' )} aria-labelledby="{$customtag.id}"{/if}>
{if $customtag.attr.title|ne( '' )}<h3 class="exp-cm__title exp-tag-product-safety-notice__title" id="{$customtag.id}">{$customtag.attr.title}</h3>{/if}
{if or( $customtag.attr.manufacturer|ne( '' ), $customtag.attr.address|ne( '' ), $customtag.attr.email|ne( '' ) )}<dl class="exp-cm__facts">{if $customtag.attr.manufacturer|ne( '' )}<div class="exp-cm__fact"><dt>{'Manufacturer'|i18n( 'design/standard/content/datatype/customtag' )}</dt><dd>{$customtag.attr.manufacturer}</dd></div>{/if}{if $customtag.attr.address|ne( '' )}<div class="exp-cm__fact"><dt>{'Address'|i18n( 'design/standard/content/datatype/customtag' )}</dt><dd>{$customtag.attr.address|nl2br}</dd></div>{/if}{if $customtag.attr.email|ne( '' )}<div class="exp-cm__fact"><dt>{'E-mail address'|i18n( 'design/standard/content/datatype/customtag' )}</dt><dd><a href="mailto:{$customtag.attr.email}">{$customtag.attr.email}</a></dd></div>{/if}</dl>{/if}
{if $content|trim|ne( '' )}<div class="exp-cm__body">{$content}</div>{/if}
</section>{$customtag.assets}
