{* Library tag product_recall_notice (content.ini [product_recall_notice]). A recall of a product with the affected items, what to do and a hotline.
   Commerce family layout (stylesheets/customtags/commerce.css); every value comes escaped from $customtag.
   Override this template per design. *}
<section class="exp-tag exp-tag-product-recall-notice exp-cm exp-cm--block" data-exp-tag="product_recall_notice"{if $customtag.attr.title|ne( '' )} aria-labelledby="{$customtag.id}"{/if}>
{if $customtag.attr.title|ne( '' )}<h3 class="exp-cm__title exp-tag-product-recall-notice__title" id="{$customtag.id}">{$customtag.attr.title}</h3>{/if}
{if or( $customtag.attr.date|ne( '' ), $customtag.attr.phone|ne( '' ) )}<dl class="exp-cm__facts">{if $customtag.attr.date|ne( '' )}<div class="exp-cm__fact"><dt>{'Date'|i18n( 'design/standard/content/datatype/customtag' )}</dt><dd><time datetime="{$customtag.attr.date}">{$customtag.value.date.timestamp|l10n( 'shortdate' )}</time></dd></div>{/if}{if $customtag.attr.phone|ne( '' )}<div class="exp-cm__fact"><dt>{'Phone number'|i18n( 'design/standard/content/datatype/customtag' )}</dt><dd><a href="tel:{$customtag.attr.phone}">{$customtag.attr.phone}</a></dd></div>{/if}</dl>{/if}
{if $content|trim|ne( '' )}<div class="exp-cm__body">{$content}</div>{/if}
{if $customtag.attr.info_url|ne( '' )}<p class="exp-cm__links">{if $customtag.attr.info_url|ne( '' )}<a class="exp-cm__link" href="{$customtag.attr.info_url}">{'More information'|i18n( 'design/standard/content/datatype/customtag' )}</a> {/if}</p>{/if}
</section>{$customtag.assets}
