{* Library tag same_day_delivery (content.ini [same_day_delivery]). A note that orders placed before a time arrive the same day, in a region.
   Commerce family layout (stylesheets/customtags/commerce.css); every value comes escaped from $customtag.
   Override this template per design. *}
<aside class="exp-tag exp-tag-same-day-delivery exp-cm exp-cm--block" data-exp-tag="same_day_delivery" role="note">
{if $customtag.attr.cutoff|ne( '' )}<p class="exp-cm__say">{'Order by %1 for delivery today'|i18n( 'design/standard/content/datatype/customtag', , hash( '%1', $customtag.attr.cutoff ) )}</p>{/if}
{if $customtag.attr.region|ne( '' )}<dl class="exp-cm__facts">{if $customtag.attr.region|ne( '' )}<div class="exp-cm__fact"><dt>{'Region'|i18n( 'design/standard/content/datatype/customtag' )}</dt><dd>{$customtag.attr.region}</dd></div>{/if}</dl>{/if}
{if $content|trim|ne( '' )}<div class="exp-cm__body">{$content}</div>{/if}
</aside>{$customtag.assets}
