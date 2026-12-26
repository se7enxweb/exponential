{* Library tag age_restriction_notice (content.ini [age_restriction_notice]). A notice that a product is sold only to people of a minimum age.
   Commerce family layout (stylesheets/customtags/commerce.css); every value comes escaped from $customtag.
   Override this template per design. *}
<aside class="exp-tag exp-tag-age-restriction-notice exp-cm exp-cm--block" data-exp-tag="age_restriction_notice" role="note">
{if $customtag.attr.age|ne( '' )}<p class="exp-cm__say">{'Sold only to persons aged %1 or over.'|i18n( 'design/standard/content/datatype/customtag', , hash( '%1', $customtag.attr.age ) )}</p>{/if}
{if $content|trim|ne( '' )}<div class="exp-cm__body">{$content}</div>{/if}
</aside>{$customtag.assets}
