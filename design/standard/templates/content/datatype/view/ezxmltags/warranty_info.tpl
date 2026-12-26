{* Library tag warranty_info (content.ini [warranty_info]). The warranty or guarantee of a product: how many years it runs and where the terms are.
   Commerce family layout (stylesheets/customtags/commerce.css); every value comes escaped from $customtag.
   Override this template per design. *}
<section class="exp-tag exp-tag-warranty-info exp-cm exp-cm--block" data-exp-tag="warranty_info"{if $customtag.attr.title|ne( '' )} aria-labelledby="{$customtag.id}"{/if}>
{if $customtag.attr.title|ne( '' )}<h3 class="exp-cm__title exp-tag-warranty-info__title" id="{$customtag.id}">{$customtag.attr.title}</h3>{/if}
{if $customtag.attr.years|ne( '' )}<p class="exp-cm__say">{'%1-year warranty'|i18n( 'design/standard/content/datatype/customtag', , hash( '%1', $customtag.attr.years ) )}</p>{/if}
{if $content|trim|ne( '' )}<div class="exp-cm__body">{$content}</div>{/if}
{if $customtag.attr.info_url|ne( '' )}<p class="exp-cm__links">{if $customtag.attr.info_url|ne( '' )}<a class="exp-cm__link" href="{$customtag.attr.info_url}">{'More information'|i18n( 'design/standard/content/datatype/customtag' )}</a> {/if}</p>{/if}
</section>{$customtag.assets}
