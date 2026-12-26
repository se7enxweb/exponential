{* Library tag product_reviews (content.ini [product_reviews]). A list of customer reviews of a product, with the average rating on top.
   Commerce family layout (stylesheets/customtags/commerce.css); every value comes escaped from $customtag.
   Override this template per design. *}
<section class="exp-tag exp-tag-product-reviews exp-cm exp-cm--block" data-exp-tag="product_reviews"{if $customtag.attr.title|ne( '' )} aria-labelledby="{$customtag.id}"{/if}>
{if $customtag.attr.title|ne( '' )}<h3 class="exp-cm__title exp-tag-product-reviews__title" id="{$customtag.id}">{$customtag.attr.title}</h3>{/if}
{if $customtag.attr.rating|ne( '' )}<p class="exp-cm__rating"><meter class="exp-cm__meter" min="0" max="5" value="{$customtag.attr.rating}" aria-hidden="true"></meter> <span>{'%1 out of 5'|i18n( 'design/standard/content/datatype/customtag', , hash( '%1', $customtag.attr.rating ) )}</span>{if $customtag.attr.review_count|ne( '' )} <span class="exp-cm__count">{'(%1 reviews)'|i18n( 'design/standard/content/datatype/customtag', , hash( '%1', $customtag.attr.review_count ) )}</span>{/if}</p>{/if}
{if $content|trim|ne( '' )}<div class="exp-cm__body">{$content}</div>{/if}
{if $customtag.attr.url|ne( '' )}<p class="exp-cm__actions"><a class="exp-cm__action" href="{$customtag.attr.url}">{if $customtag.attr.label|ne( '' )}{$customtag.attr.label}{else}{'Write a review'|i18n( 'design/standard/content/datatype/customtag' )}{/if}</a></p>{/if}
</section>{$customtag.jsonld}{$customtag.assets}
