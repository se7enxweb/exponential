{* Library tag catalog_download (content.ini [catalog_download]). A download of the product catalogue as a file, with format and size.
   Commerce family layout (stylesheets/customtags/commerce.css); every value comes escaped from $customtag.
   Override this template per design. *}
<section class="exp-tag exp-tag-catalog-download exp-cm exp-cm--block" data-exp-tag="catalog_download"{if $customtag.attr.title|ne( '' )} aria-labelledby="{$customtag.id}"{/if}>
{if $customtag.attr.image|ne( '' )}<img class="exp-cm__image" src="{$customtag.attr.image}" alt="{$customtag.attr.alt}" loading="lazy" decoding="async">{/if}
{if $customtag.attr.title|ne( '' )}<h3 class="exp-cm__title exp-tag-catalog-download__title" id="{$customtag.id}">{$customtag.attr.title}</h3>{/if}
{if or( $customtag.attr.format|ne( '' ), $customtag.attr.file_size|ne( '' ) )}<dl class="exp-cm__facts">{if $customtag.attr.format|ne( '' )}<div class="exp-cm__fact"><dt>{'File format'|i18n( 'design/standard/content/datatype/customtag' )}</dt><dd>{$customtag.attr.format}</dd></div>{/if}{if $customtag.attr.file_size|ne( '' )}<div class="exp-cm__fact"><dt>{'File size'|i18n( 'design/standard/content/datatype/customtag' )}</dt><dd>{$customtag.attr.file_size}</dd></div>{/if}</dl>{/if}
{if $content|trim|ne( '' )}<div class="exp-cm__body">{$content}</div>{/if}
{if $customtag.attr.url|ne( '' )}<p class="exp-cm__actions"><a class="exp-cm__action" href="{$customtag.attr.url}">{if $customtag.attr.label|ne( '' )}{$customtag.attr.label}{else}{'Download the catalogue'|i18n( 'design/standard/content/datatype/customtag' )}{/if}</a></p>{/if}
</section>{$customtag.assets}
