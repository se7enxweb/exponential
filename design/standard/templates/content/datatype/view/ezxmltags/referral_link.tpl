{* Library tag referral_link (content.ini [referral_link]). A refer-a-friend offer with the reward and a personal code to copy.
   Commerce family layout (stylesheets/customtags/commerce.css); every value comes escaped from $customtag.
   Override this template per design. *}
<section class="exp-tag exp-tag-referral-link exp-cm exp-cm--block" data-exp-tag="referral_link"{if $customtag.attr.title|ne( '' )} aria-labelledby="{$customtag.id}"{/if}>
{if $customtag.attr.title|ne( '' )}<h3 class="exp-cm__title exp-tag-referral-link__title" id="{$customtag.id}">{$customtag.attr.title}</h3>{/if}
{if $customtag.attr.reward|ne( '' )}<p class="exp-cm__lead exp-tag-referral-link__reward">{$customtag.attr.reward}</p>{/if}
{if $customtag.attr.code|ne( '' )}<p class="exp-cm__code-row"><code class="exp-cm__code" id="{$customtag.id}-code">{$customtag.attr.code}</code> <button type="button" class="exp-cm__copy" data-exp-copy="{$customtag.id}-code" data-exp-copied="{'Code copied'|i18n( 'design/standard/content/datatype/customtag' )}" hidden>{'Copy code'|i18n( 'design/standard/content/datatype/customtag' )}</button><span class="exp-cm__sr" role="status" data-exp-copy-status></span></p>{/if}
{if $content|trim|ne( '' )}<div class="exp-cm__body">{$content}</div>{/if}
{if $customtag.attr.terms_url|ne( '' )}<p class="exp-cm__links">{if $customtag.attr.terms_url|ne( '' )}<a class="exp-cm__link" href="{$customtag.attr.terms_url}">{'Terms and conditions'|i18n( 'design/standard/content/datatype/customtag' )}</a> {/if}</p>{/if}
{if $customtag.attr.url|ne( '' )}<p class="exp-cm__actions"><a class="exp-cm__action" href="{$customtag.attr.url}">{if $customtag.attr.label|ne( '' )}{$customtag.attr.label}{else}{'Invite friends'|i18n( 'design/standard/content/datatype/customtag' )}{/if}</a></p>{/if}
</section>{$customtag.assets}
