{* Library tag cta_banner (content.ini [cta_banner]). A wide banner that promotes a campaign, product or page, with image and button.
   Commerce family layout (stylesheets/customtags/commerce.css); every value comes escaped from $customtag.
   Override this template per design. *}
<section class="exp-tag exp-tag-cta-banner exp-cm exp-cm--block exp-tag-cta-banner--{$customtag.attr.color} exp-cm--{$customtag.attr.color} exp-tag-cta-banner--{$customtag.attr.alignment} exp-cm--{$customtag.attr.alignment}" data-exp-tag="cta_banner"{if $customtag.attr.headline|ne( '' )} aria-labelledby="{$customtag.id}"{/if}>
{if $customtag.attr.image|ne( '' )}<img class="exp-cm__image" src="{$customtag.attr.image}" alt="{$customtag.attr.alt}" loading="lazy" decoding="async">{/if}
{if $customtag.attr.headline|ne( '' )}<h3 class="exp-cm__title exp-tag-cta-banner__title" id="{$customtag.id}">{$customtag.attr.headline}</h3>{/if}
{if $customtag.attr.subtitle|ne( '' )}<p class="exp-cm__lead exp-tag-cta-banner__subtitle">{$customtag.attr.subtitle}</p>{/if}
{if $content|trim|ne( '' )}<div class="exp-cm__body">{$content}</div>{/if}
{if $customtag.attr.url|ne( '' )}<p class="exp-cm__actions"><a class="exp-cm__action" href="{$customtag.attr.url}">{if $customtag.attr.label|ne( '' )}{$customtag.attr.label}{else}{'Learn more'|i18n( 'design/standard/content/datatype/customtag' )}{/if}</a></p>{/if}
</section>{$customtag.assets}
