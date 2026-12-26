{* Library tag delivery_area (content.ini [delivery_area]). Where the shop delivers, inside a notice.
   Commerce family layout (stylesheets/customtags/commerce.css); every value comes escaped from $customtag.
   Override this template per design. *}
<aside class="exp-tag exp-tag-delivery-area exp-cm exp-cm--block" data-exp-tag="delivery_area" role="note">
{if $customtag.attr.region|ne( '' )}<p class="exp-cm__say">{'We deliver to: %1'|i18n( 'design/standard/content/datatype/customtag', , hash( '%1', $customtag.attr.region ) )}</p>{/if}
{if $content|trim|ne( '' )}<div class="exp-cm__body">{$content}</div>{/if}
</aside>{$customtag.assets}
