{* Library tag packaging_info (content.ini [packaging_info]). What a product is packed in and how to dispose of the packaging.
   Commerce family layout (stylesheets/customtags/commerce.css); every value comes escaped from $customtag.
   Override this template per design. *}
<section class="exp-tag exp-tag-packaging-info exp-cm exp-cm--block" data-exp-tag="packaging_info"{if $customtag.attr.title|ne( '' )} aria-labelledby="{$customtag.id}"{/if}>
{if $customtag.attr.title|ne( '' )}<h3 class="exp-cm__title exp-tag-packaging-info__title" id="{$customtag.id}">{$customtag.attr.title}</h3>{/if}
{if $customtag.attr.materials|ne( '' )}<dl class="exp-cm__facts">{if $customtag.attr.materials|ne( '' )}<div class="exp-cm__fact"><dt>{'Composition'|i18n( 'design/standard/content/datatype/customtag' )}</dt><dd>{$customtag.attr.materials}</dd></div>{/if}</dl>{/if}
{if $content|trim|ne( '' )}<div class="exp-cm__body">{$content}</div>{/if}
</section>{$customtag.assets}
