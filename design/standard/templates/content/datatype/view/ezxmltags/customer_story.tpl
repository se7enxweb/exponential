{* Library tag customer_story (content.ini [customer_story]). A short teaser of a customer success story with the key result and a link to the full story.
   Commerce family layout (stylesheets/customtags/commerce.css); every value comes escaped from $customtag.
   Override this template per design. *}
<article class="exp-tag exp-tag-customer-story exp-cm exp-cm--block" data-exp-tag="customer_story"{if $customtag.attr.title|ne( '' )} aria-labelledby="{$customtag.id}"{/if}>
{if $customtag.attr.image|ne( '' )}<img class="exp-cm__image" src="{$customtag.attr.image}" alt="{$customtag.attr.alt}" loading="lazy" decoding="async">{/if}
{if $customtag.attr.title|ne( '' )}<h3 class="exp-cm__title exp-tag-customer-story__title" id="{$customtag.id}">{$customtag.attr.title}</h3>{/if}
{if $customtag.attr.result|ne( '' )}<p class="exp-cm__lead exp-tag-customer-story__result">{$customtag.attr.result}</p>{/if}
{if $customtag.attr.company|ne( '' )}<p class="exp-cm__attribution">{if $customtag.attr.company|ne( '' )}<span class="exp-cm__author">{$customtag.attr.company}</span>{/if}</p>{/if}
{if $content|trim|ne( '' )}<div class="exp-cm__body">{$content}</div>{/if}
{if $customtag.attr.url|ne( '' )}<p class="exp-cm__actions"><a class="exp-cm__action" href="{$customtag.attr.url}">{if $customtag.attr.label|ne( '' )}{$customtag.attr.label}{else}{'Read the case study'|i18n( 'design/standard/content/datatype/customtag' )}{/if}</a></p>{/if}
</article>{$customtag.assets}
