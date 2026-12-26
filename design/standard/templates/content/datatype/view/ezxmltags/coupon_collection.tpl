{* Library tag coupon_collection (content.ini [coupon_collection]). Several coupons shown together.
   Commerce family layout (stylesheets/customtags/commerce.css); every value comes escaped from $customtag.
   Override this template per design. *}
<section class="exp-tag exp-tag-coupon-collection exp-cm exp-cm--block" data-exp-tag="coupon_collection"{if $customtag.attr.title|ne( '' )} aria-labelledby="{$customtag.id}"{/if}>
{if $customtag.attr.title|ne( '' )}<h3 class="exp-cm__title exp-tag-coupon-collection__title" id="{$customtag.id}">{$customtag.attr.title}</h3>{/if}
{if $content|trim|ne( '' )}<div class="exp-cm__body">{$content}</div>{/if}
</section>{$customtag.assets}
