{* Library tag sustainability_badge (content.ini [sustainability_badge]). An environmental or social certification of a product, with a link to the certifier.
   Commerce family layout (stylesheets/customtags/commerce.css); every value comes escaped from $customtag.
   Override this template per design. *}
<aside class="exp-tag exp-tag-sustainability-badge exp-cm exp-cm--block" data-exp-tag="sustainability_badge" role="note"{if $customtag.attr.certification|ne( '' )} aria-labelledby="{$customtag.id}"{/if}>
{if $customtag.attr.certification|ne( '' )}<h3 class="exp-cm__title exp-tag-sustainability-badge__title" id="{$customtag.id}">{$customtag.attr.certification}</h3>{/if}
{if $content|trim|ne( '' )}<div class="exp-cm__body">{$content}</div>{/if}
{if $customtag.attr.info_url|ne( '' )}<p class="exp-cm__links">{if $customtag.attr.info_url|ne( '' )}<a class="exp-cm__link" href="{$customtag.attr.info_url}">{'More information'|i18n( 'design/standard/content/datatype/customtag' )}</a> {/if}</p>{/if}
</aside>{$customtag.assets}
