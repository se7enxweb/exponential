{* Library tag withdrawal_notice (content.ini [withdrawal_notice]). The consumer's right to withdraw from a distance contract within a number of days, with a link to the full text.
   Commerce family layout (stylesheets/customtags/commerce.css); every value comes escaped from $customtag.
   Override this template per design. *}
<section class="exp-tag exp-tag-withdrawal-notice exp-cm exp-cm--block" data-exp-tag="withdrawal_notice"{if $customtag.attr.title|ne( '' )} aria-labelledby="{$customtag.id}"{/if}>
{if $customtag.attr.title|ne( '' )}<h3 class="exp-cm__title exp-tag-withdrawal-notice__title" id="{$customtag.id}">{$customtag.attr.title}</h3>{/if}
{if $customtag.attr.days|ne( '' )}<p class="exp-cm__say">{'You can withdraw from this contract within %1 days without giving a reason.'|i18n( 'design/standard/content/datatype/customtag', , hash( '%1', $customtag.attr.days ) )}</p>{/if}
{if $content|trim|ne( '' )}<div class="exp-cm__body">{$content}</div>{/if}
{if $customtag.attr.info_url|ne( '' )}<p class="exp-cm__links">{if $customtag.attr.info_url|ne( '' )}<a class="exp-cm__link" href="{$customtag.attr.info_url}">{'More information'|i18n( 'design/standard/content/datatype/customtag' )}</a> {/if}</p>{/if}
</section>{$customtag.assets}
