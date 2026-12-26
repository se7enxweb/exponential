{* Library tag product_features (content.ini [product_features]). A list of the key features of a product, each marked with a check.
   Commerce family layout (stylesheets/customtags/commerce.css); every value comes escaped from $customtag.
   Override this template per design. *}
<section class="exp-tag exp-tag-product-features exp-cm exp-cm--block" data-exp-tag="product_features"{if $customtag.attr.title|ne( '' )} aria-labelledby="{$customtag.id}"{/if}>
{if $customtag.attr.title|ne( '' )}<h3 class="exp-cm__title exp-tag-product-features__title" id="{$customtag.id}">{$customtag.attr.title}</h3>{/if}
{if $content|trim|ne( '' )}<div class="exp-cm__body">{$content}</div>{/if}
</section>{$customtag.assets}
