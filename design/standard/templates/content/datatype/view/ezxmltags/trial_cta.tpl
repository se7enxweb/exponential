{* Library tag trial_cta (content.ini [trial_cta]). A free trial for a number of days, and whether payment details are needed.
   Commerce family layout (stylesheets/customtags/commerce.css); every value comes escaped from $customtag.
   Override this template per design. *}
<section class="exp-tag exp-tag-trial-cta exp-cm exp-cm--block" data-exp-tag="trial_cta"{if $customtag.attr.title|ne( '' )} aria-labelledby="{$customtag.id}"{/if}>
{if $customtag.attr.title|ne( '' )}<h3 class="exp-cm__title exp-tag-trial-cta__title" id="{$customtag.id}">{$customtag.attr.title}</h3>{/if}
{if $customtag.attr.days|ne( '' )}<p class="exp-cm__say">{'Free for %1 days'|i18n( 'design/standard/content/datatype/customtag', , hash( '%1', $customtag.attr.days ) )}</p>{/if}
<p class="exp-cm__check">{if $customtag.value.card_required}<span class="exp-cm__mark" aria-hidden="true">&#10003;</span> {'Payment details required: yes'|i18n( 'design/standard/content/datatype/customtag' )}{else}<span class="exp-cm__mark exp-cm__mark--no" aria-hidden="true">&#10007;</span> {'Payment details required: no'|i18n( 'design/standard/content/datatype/customtag' )}{/if}</p>
{if $content|trim|ne( '' )}<div class="exp-cm__body">{$content}</div>{/if}
{if $customtag.attr.url|ne( '' )}<p class="exp-cm__actions"><a class="exp-cm__action" href="{$customtag.attr.url}">{if $customtag.attr.label|ne( '' )}{$customtag.attr.label}{else}{'Start the free trial'|i18n( 'design/standard/content/datatype/customtag' )}{/if}</a></p>{/if}
</section>{$customtag.assets}
