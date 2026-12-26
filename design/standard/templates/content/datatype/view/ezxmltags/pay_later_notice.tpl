{* Library tag pay_later_notice (content.ini [pay_later_notice]). A note that the reader can pay within a number of days, with the provider and terms.
   Commerce family layout (stylesheets/customtags/commerce.css); every value comes escaped from $customtag.
   Override this template per design. *}
<aside class="exp-tag exp-tag-pay-later-notice exp-cm exp-cm--block" data-exp-tag="pay_later_notice" role="note">
{if $customtag.attr.days|ne( '' )}<p class="exp-cm__say">{'Pay within %1 days'|i18n( 'design/standard/content/datatype/customtag', , hash( '%1', $customtag.attr.days ) )}</p>{/if}
{if $customtag.attr.provider|ne( '' )}<dl class="exp-cm__facts">{if $customtag.attr.provider|ne( '' )}<div class="exp-cm__fact"><dt>{'Provider'|i18n( 'design/standard/content/datatype/customtag' )}</dt><dd>{$customtag.attr.provider}</dd></div>{/if}</dl>{/if}
{if $content|trim|ne( '' )}<div class="exp-cm__body">{$content}</div>{/if}
{if $customtag.attr.info_url|ne( '' )}<p class="exp-cm__links">{if $customtag.attr.info_url|ne( '' )}<a class="exp-cm__link" href="{$customtag.attr.info_url}">{'More information'|i18n( 'design/standard/content/datatype/customtag' )}</a> {/if}</p>{/if}
</aside>{$customtag.assets}
