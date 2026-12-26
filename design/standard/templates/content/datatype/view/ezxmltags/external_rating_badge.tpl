{* Library tag external_rating_badge (content.ini [external_rating_badge]). The rating on a review platform, as text with a link, without a widget of the platform.
   Commerce family layout (stylesheets/customtags/commerce.css); every value comes escaped from $customtag.
   Override this template per design. *}
<div class="exp-tag exp-tag-external-rating-badge exp-cm exp-cm--block" data-exp-tag="external_rating_badge">
{if $customtag.attr.rating|ne( '' )}<p class="exp-cm__rating"><meter class="exp-cm__meter" min="0" max="5" value="{$customtag.attr.rating}" aria-hidden="true"></meter> <span>{'%1 out of 5'|i18n( 'design/standard/content/datatype/customtag', , hash( '%1', $customtag.attr.rating ) )}</span>{if $customtag.attr.review_count|ne( '' )} <span class="exp-cm__count">{'(%1 reviews)'|i18n( 'design/standard/content/datatype/customtag', , hash( '%1', $customtag.attr.review_count ) )}</span>{/if}</p>{/if}
{if $customtag.attr.platform|ne( '' )}<dl class="exp-cm__facts">{if $customtag.attr.platform|ne( '' )}<div class="exp-cm__fact"><dt>{'Platform'|i18n( 'design/standard/content/datatype/customtag' )}</dt><dd>{$customtag.attr.platform}</dd></div>{/if}</dl>{/if}
{if $customtag.attr.url|ne( '' )}<p class="exp-cm__actions"><a class="exp-cm__action" href="{$customtag.attr.url}">{'See all reviews'|i18n( 'design/standard/content/datatype/customtag' )}</a></p>{/if}
</div>{$customtag.assets}
