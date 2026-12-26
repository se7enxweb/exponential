{* Library tag feature_highlight (content.ini [feature_highlight]). One outstanding feature of a product with image and text.
   Commerce family layout (stylesheets/customtags/commerce.css); every value comes escaped from $customtag.
   Override this template per design. *}
<section class="exp-tag exp-tag-feature-highlight exp-cm exp-cm--block" data-exp-tag="feature_highlight"{if $customtag.attr.title|ne( '' )} aria-labelledby="{$customtag.id}"{/if}>
{if $customtag.attr.image|ne( '' )}<img class="exp-cm__image" src="{$customtag.attr.image}" alt="{$customtag.attr.alt}" loading="lazy" decoding="async">{/if}
{if $customtag.attr.title|ne( '' )}<h3 class="exp-cm__title exp-tag-feature-highlight__title" id="{$customtag.id}">{$customtag.attr.title}</h3>{/if}
{if $customtag.attr.text|ne( '' )}<p class="exp-cm__lead exp-tag-feature-highlight__text">{$customtag.attr.text|nl2br}</p>{/if}
{if $content|trim|ne( '' )}<div class="exp-cm__body">{$content}</div>{/if}
{if $customtag.attr.url|ne( '' )}<p class="exp-cm__actions"><a class="exp-cm__action" href="{$customtag.attr.url}">{if $customtag.attr.label|ne( '' )}{$customtag.attr.label}{else}{'Learn more'|i18n( 'design/standard/content/datatype/customtag' )}{/if}</a></p>{/if}
</section>{$customtag.assets}
