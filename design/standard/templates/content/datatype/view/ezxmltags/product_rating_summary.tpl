{* Library tag product_rating_summary (content.ini [product_rating_summary]). The average rating of a product with the number of reviews and a link to them.
   Commerce family layout (stylesheets/customtags/commerce.css); every value comes escaped from $customtag.
   Override this template per design. *}
<div class="exp-tag exp-tag-product-rating-summary exp-cm exp-cm--block" data-exp-tag="product_rating_summary">
{if $customtag.attr.rating|ne( '' )}<p class="exp-cm__rating"><meter class="exp-cm__meter" min="0" max="5" value="{$customtag.attr.rating}" aria-hidden="true"></meter> <span>{'%1 out of 5'|i18n( 'design/standard/content/datatype/customtag', , hash( '%1', $customtag.attr.rating ) )}</span>{if $customtag.attr.review_count|ne( '' )} <span class="exp-cm__count">{'(%1 reviews)'|i18n( 'design/standard/content/datatype/customtag', , hash( '%1', $customtag.attr.review_count ) )}</span>{/if}</p>{/if}
{if $customtag.attr.url|ne( '' )}<p class="exp-cm__actions"><a class="exp-cm__action" href="{$customtag.attr.url}">{'Read the reviews'|i18n( 'design/standard/content/datatype/customtag' )}</a></p>{/if}
</div>{$customtag.jsonld}{$customtag.assets}
