{* Library tag guarantee_badge (content.ini [guarantee_badge]). A money-back guarantee for a number of days, with a link to its terms.
   Commerce family layout (stylesheets/customtags/commerce.css); every value comes escaped from $customtag.
   Override this template per design. *}
<aside class="exp-tag exp-tag-guarantee-badge exp-cm exp-cm--block" data-exp-tag="guarantee_badge" role="note"{if $customtag.attr.title|ne( '' )} aria-labelledby="{$customtag.id}"{/if}>
{if $customtag.attr.title|ne( '' )}<h3 class="exp-cm__title exp-tag-guarantee-badge__title" id="{$customtag.id}">{$customtag.attr.title}</h3>{/if}
{if $customtag.attr.days|ne( '' )}<p class="exp-cm__say">{'%1-day money-back guarantee'|i18n( 'design/standard/content/datatype/customtag', , hash( '%1', $customtag.attr.days ) )}</p>{/if}
{if $content|trim|ne( '' )}<div class="exp-cm__body">{$content}</div>{/if}
{if $customtag.attr.terms_url|ne( '' )}<p class="exp-cm__links">{if $customtag.attr.terms_url|ne( '' )}<a class="exp-cm__link" href="{$customtag.attr.terms_url}">{'Terms and conditions'|i18n( 'design/standard/content/datatype/customtag' )}</a> {/if}</p>{/if}
</aside>{$customtag.assets}
