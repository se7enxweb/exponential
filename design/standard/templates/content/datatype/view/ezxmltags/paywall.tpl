{* Library tag paywall (content.ini [paywall]). A notice that the rest of a text is for subscribers, with links to subscribe and sign in.
   Commerce family layout (stylesheets/customtags/commerce.css); every value comes escaped from $customtag.
   Override this template per design. *}
<aside class="exp-tag exp-tag-paywall exp-cm exp-cm--block" data-exp-tag="paywall" role="note"{if $customtag.attr.title|ne( '' )} aria-labelledby="{$customtag.id}"{/if}>
{if $customtag.attr.title|ne( '' )}<h3 class="exp-cm__title exp-tag-paywall__title" id="{$customtag.id}">{$customtag.attr.title}</h3>{/if}
{if $customtag.attr.text|ne( '' )}<p class="exp-cm__lead exp-tag-paywall__text">{$customtag.attr.text|nl2br}</p>{/if}
{if $content|trim|ne( '' )}<div class="exp-cm__body">{$content}</div>{/if}
{if $customtag.attr.url|ne( '' )}<p class="exp-cm__actions"><a class="exp-cm__action" href="{$customtag.attr.url}">{if $customtag.attr.label|ne( '' )}{$customtag.attr.label}{else}{'Subscribe'|i18n( 'design/standard/content/datatype/customtag' )}{/if}</a>{if $customtag.attr.secondary_url|ne( '' )} <a class="exp-cm__action exp-cm__action--secondary" href="{$customtag.attr.secondary_url}">{if $customtag.attr.secondary_label|ne( '' )}{$customtag.attr.secondary_label}{else}{'More information'|i18n( 'design/standard/content/datatype/customtag' )}{/if}</a>{/if}</p>{/if}
</aside>{$customtag.assets}
