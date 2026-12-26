{* Library tag returns_policy_box (content.ini [returns_policy_box]). How many days the reader has to return a product and whether returns are free.
   Commerce family layout (stylesheets/customtags/commerce.css); every value comes escaped from $customtag.
   Override this template per design. *}
<section class="exp-tag exp-tag-returns-policy-box exp-cm exp-cm--block" data-exp-tag="returns_policy_box"{if $customtag.attr.title|ne( '' )} aria-labelledby="{$customtag.id}"{/if}>
{if $customtag.attr.title|ne( '' )}<h3 class="exp-cm__title exp-tag-returns-policy-box__title" id="{$customtag.id}">{$customtag.attr.title}</h3>{/if}
{if $customtag.attr.days|ne( '' )}<p class="exp-cm__say">{'Returns within %1 days'|i18n( 'design/standard/content/datatype/customtag', , hash( '%1', $customtag.attr.days ) )}</p>{/if}
<p class="exp-cm__check">{if $customtag.value.free_returns}<span class="exp-cm__mark" aria-hidden="true">&#10003;</span> {'Free returns: yes'|i18n( 'design/standard/content/datatype/customtag' )}{else}<span class="exp-cm__mark exp-cm__mark--no" aria-hidden="true">&#10007;</span> {'Free returns: no'|i18n( 'design/standard/content/datatype/customtag' )}{/if}</p>
{if $content|trim|ne( '' )}<div class="exp-cm__body">{$content}</div>{/if}
{if $customtag.attr.info_url|ne( '' )}<p class="exp-cm__links">{if $customtag.attr.info_url|ne( '' )}<a class="exp-cm__link" href="{$customtag.attr.info_url}">{'More information'|i18n( 'design/standard/content/datatype/customtag' )}</a> {/if}</p>{/if}
</section>{$customtag.assets}
