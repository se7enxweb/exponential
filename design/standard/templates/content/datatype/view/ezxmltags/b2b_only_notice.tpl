{* Library tag b2b_only_notice (content.ini [b2b_only_notice]). A notice that the shop sells only to businesses and prices exclude VAT.
   Commerce family layout (stylesheets/customtags/commerce.css); every value comes escaped from $customtag.
   Override this template per design. *}
<aside class="exp-tag exp-tag-b2b-only-notice exp-cm exp-cm--block" data-exp-tag="b2b_only_notice" role="note">
{if true()}<p class="exp-cm__say">{'We sell to business customers only. All prices exclude VAT.'|i18n( 'design/standard/content/datatype/customtag' )}</p>{/if}
{if $content|trim|ne( '' )}<div class="exp-cm__body">{$content}</div>{/if}
{if $customtag.attr.info_url|ne( '' )}<p class="exp-cm__links">{if $customtag.attr.info_url|ne( '' )}<a class="exp-cm__link" href="{$customtag.attr.info_url}">{'More information'|i18n( 'design/standard/content/datatype/customtag' )}</a> {/if}</p>{/if}
</aside>{$customtag.assets}
