{* Library tag seller_info (content.ini [seller_info]). The seller of a marketplace offer with rating, location and a link to the seller.
   Commerce family layout (stylesheets/customtags/commerce.css); every value comes escaped from $customtag.
   Override this template per design. *}
<aside class="exp-tag exp-tag-seller-info exp-cm exp-cm--block" data-exp-tag="seller_info" role="note"{if $customtag.attr.name|ne( '' )} aria-labelledby="{$customtag.id}"{/if}>
{if $customtag.attr.name|ne( '' )}<h3 class="exp-cm__title exp-tag-seller-info__title" id="{$customtag.id}">{$customtag.attr.name}</h3>{/if}
{if $customtag.attr.rating|ne( '' )}<p class="exp-cm__rating"><meter class="exp-cm__meter" min="0" max="5" value="{$customtag.attr.rating}" aria-hidden="true"></meter> <span>{'%1 out of 5'|i18n( 'design/standard/content/datatype/customtag', , hash( '%1', $customtag.attr.rating ) )}</span>{if $customtag.attr.review_count|ne( '' )} <span class="exp-cm__count">{'(%1 reviews)'|i18n( 'design/standard/content/datatype/customtag', , hash( '%1', $customtag.attr.review_count ) )}</span>{/if}</p>{/if}
{if $customtag.attr.location|ne( '' )}<dl class="exp-cm__facts">{if $customtag.attr.location|ne( '' )}<div class="exp-cm__fact"><dt>{'Location'|i18n( 'design/standard/content/datatype/customtag' )}</dt><dd>{$customtag.attr.location}</dd></div>{/if}</dl>{/if}
{if $content|trim|ne( '' )}<div class="exp-cm__body">{$content}</div>{/if}
{if $customtag.attr.url|ne( '' )}<p class="exp-cm__actions"><a class="exp-cm__action" href="{$customtag.attr.url}">{if $customtag.attr.label|ne( '' )}{$customtag.attr.label}{else}{'Visit the seller'|i18n( 'design/standard/content/datatype/customtag' )}{/if}</a></p>{/if}
</aside>{$customtag.assets}
