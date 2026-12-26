{* Library tag shipping_delay_notice (content.ini [shipping_delay_notice]). A notice that orders ship later than usual, for example before holidays.
   Commerce family layout (stylesheets/customtags/commerce.css); every value comes escaped from $customtag.
   Override this template per design. *}
<aside class="exp-tag exp-tag-shipping-delay-notice exp-cm exp-cm--block" data-exp-tag="shipping_delay_notice" role="note">
{if $customtag.attr.days|ne( '' )}<p class="exp-cm__say">{'Orders currently ship within %1 days.'|i18n( 'design/standard/content/datatype/customtag', , hash( '%1', $customtag.attr.days ) )}</p>{/if}
{if $content|trim|ne( '' )}<div class="exp-cm__body">{$content}</div>{/if}
</aside>{$customtag.assets}
