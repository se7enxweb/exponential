{* Library tag product_link (content.ini [product_link]). A link to a product inside a sentence, with its price.
   Commerce family layout (stylesheets/customtags/commerce.css); every value comes escaped from $customtag.
   Override this template per design. *}
<span class="exp-tag exp-tag-product-link exp-cm exp-cm--inline" data-exp-tag="product_link">{if $customtag.attr.url|ne( '' )}<a class="exp-cm__inline-link" href="{$customtag.attr.url}">{$content}</a>{else}{$content}{/if} {if $customtag.attr.price|ne( '' )}<span class="exp-cm__price"><data class="exp-cm__amount" value="{$customtag.attr.price}">{$customtag.attr.price}</data> <span class="exp-cm__currency">{$customtag.attr.currency|upcase}</span></span>{/if}</span>{$customtag.assets}
