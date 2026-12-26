{* Library tag customer_feedback_prompt (content.ini [customer_feedback_prompt]). A short question such as "Was this helpful?" with a yes and a no link.
   Commerce family layout (stylesheets/customtags/commerce.css); every value comes escaped from $customtag.
   Override this template per design. *}
<aside class="exp-tag exp-tag-customer-feedback-prompt exp-cm exp-cm--block" data-exp-tag="customer_feedback_prompt" role="note"{if $customtag.attr.question|ne( '' )} aria-labelledby="{$customtag.id}"{/if}>
{if $customtag.attr.question|ne( '' )}<h3 class="exp-cm__title exp-tag-customer-feedback-prompt__title" id="{$customtag.id}">{$customtag.attr.question}</h3>{/if}
{if or( $customtag.attr.yes_url|ne( '' ), $customtag.attr.no_url|ne( '' ) )}<p class="exp-cm__links">{if $customtag.attr.yes_url|ne( '' )}<a class="exp-cm__link" href="{$customtag.attr.yes_url}">{'Yes'|i18n( 'design/standard/content/datatype/customtag' )}</a> {/if}{if $customtag.attr.no_url|ne( '' )}<a class="exp-cm__link" href="{$customtag.attr.no_url}">{'No'|i18n( 'design/standard/content/datatype/customtag' )}</a> {/if}</p>{/if}
</aside>{$customtag.assets}
