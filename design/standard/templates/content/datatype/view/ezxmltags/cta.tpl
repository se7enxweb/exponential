{* Library tag cta (content.ini [cta]). A headline with a short text and one or two buttons that ask the reader to act.
   Commerce family layout (stylesheets/customtags/commerce.css); every value comes escaped from $customtag.
   Override this template per design. *}
<section class="exp-tag exp-tag-cta exp-cm exp-cm--block exp-tag-cta--{$customtag.attr.color} exp-cm--{$customtag.attr.color} exp-tag-cta--{$customtag.attr.alignment} exp-cm--{$customtag.attr.alignment}" data-exp-tag="cta"{if $customtag.attr.headline|ne( '' )} aria-labelledby="{$customtag.id}"{/if}>
{if $customtag.attr.headline|ne( '' )}<h3 class="exp-cm__title exp-tag-cta__title" id="{$customtag.id}">{$customtag.attr.headline}</h3>{/if}
{if $customtag.attr.text|ne( '' )}<p class="exp-cm__lead exp-tag-cta__text">{$customtag.attr.text|nl2br}</p>{/if}
{if $content|trim|ne( '' )}<div class="exp-cm__body">{$content}</div>{/if}
{if $customtag.attr.url|ne( '' )}<p class="exp-cm__actions"><a class="exp-cm__action" href="{$customtag.attr.url}">{if $customtag.attr.label|ne( '' )}{$customtag.attr.label}{else}{'Get started'|i18n( 'design/standard/content/datatype/customtag' )}{/if}</a>{if $customtag.attr.secondary_url|ne( '' )} <a class="exp-cm__action exp-cm__action--secondary" href="{$customtag.attr.secondary_url}">{if $customtag.attr.secondary_label|ne( '' )}{$customtag.attr.secondary_label}{else}{'More information'|i18n( 'design/standard/content/datatype/customtag' )}{/if}</a>{/if}</p>{/if}
</section>{$customtag.assets}
