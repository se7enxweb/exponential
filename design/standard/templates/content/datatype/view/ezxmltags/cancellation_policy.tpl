{* Library tag cancellation_policy (content.ini [cancellation_policy]). Until when a booking can be cancelled free of charge, and the fees after that.
   Commerce family layout (stylesheets/customtags/commerce.css); every value comes escaped from $customtag.
   Override this template per design. *}
<section class="exp-tag exp-tag-cancellation-policy exp-cm exp-cm--block" data-exp-tag="cancellation_policy"{if $customtag.attr.title|ne( '' )} aria-labelledby="{$customtag.id}"{/if}>
{if $customtag.attr.title|ne( '' )}<h3 class="exp-cm__title exp-tag-cancellation-policy__title" id="{$customtag.id}">{$customtag.attr.title}</h3>{/if}
{if $customtag.attr.days|ne( '' )}<p class="exp-cm__say">{'Free cancellation up to %1 days before arrival'|i18n( 'design/standard/content/datatype/customtag', , hash( '%1', $customtag.attr.days ) )}</p>{/if}
{if $customtag.attr.fee|ne( '' )}<dl class="exp-cm__facts">{if $customtag.attr.fee|ne( '' )}<div class="exp-cm__fact"><dt>{'Fee'|i18n( 'design/standard/content/datatype/customtag' )}</dt><dd><data class="exp-cm__amount" value="{$customtag.attr.fee}">{$customtag.attr.fee}</data> <span class="exp-cm__currency">{$customtag.attr.currency|upcase}</span></dd></div>{/if}</dl>{/if}
{if $content|trim|ne( '' )}<div class="exp-cm__body">{$content}</div>{/if}
{if $customtag.attr.info_url|ne( '' )}<p class="exp-cm__links">{if $customtag.attr.info_url|ne( '' )}<a class="exp-cm__link" href="{$customtag.attr.info_url}">{'More information'|i18n( 'design/standard/content/datatype/customtag' )}</a> {/if}</p>{/if}
</section>{$customtag.assets}
