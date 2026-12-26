{* Library tag brand_story (content.ini [brand_story]). The story of a brand: where it comes from and what it stands for.
   Commerce family layout (stylesheets/customtags/commerce.css); every value comes escaped from $customtag.
   Override this template per design. *}
<section class="exp-tag exp-tag-brand-story exp-cm exp-cm--block" data-exp-tag="brand_story"{if $customtag.attr.name|ne( '' )} aria-labelledby="{$customtag.id}"{/if}>
{if $customtag.attr.image|ne( '' )}<img class="exp-cm__image" src="{$customtag.attr.image}" alt="{$customtag.attr.alt}" loading="lazy" decoding="async">{/if}
{if $customtag.attr.name|ne( '' )}<h3 class="exp-cm__title exp-tag-brand-story__title" id="{$customtag.id}">{$customtag.attr.name}</h3>{/if}
{if $customtag.attr.year|ne( '' )}<dl class="exp-cm__facts">{if $customtag.attr.year|ne( '' )}<div class="exp-cm__fact"><dt>{'Year'|i18n( 'design/standard/content/datatype/customtag' )}</dt><dd>{$customtag.attr.year}</dd></div>{/if}</dl>{/if}
{if $content|trim|ne( '' )}<div class="exp-cm__body">{$content}</div>{/if}
</section>{$customtag.jsonld}{$customtag.assets}
