{* Library tag customer_review (content.ini [customer_review]). A review of a product or service by a customer, with rating, author and date.
   Commerce family layout (stylesheets/customtags/commerce.css); every value comes escaped from $customtag.
   Override this template per design. *}
<article class="exp-tag exp-tag-customer-review exp-cm exp-cm--block" data-exp-tag="customer_review"{if $customtag.attr.title|ne( '' )} aria-labelledby="{$customtag.id}"{/if}>
{if $customtag.attr.title|ne( '' )}<h3 class="exp-cm__title exp-tag-customer-review__title" id="{$customtag.id}">{$customtag.attr.title}</h3>{/if}
{if $customtag.attr.author|ne( '' )}<p class="exp-cm__attribution">{if $customtag.attr.author|ne( '' )}<span class="exp-cm__author">{$customtag.attr.author}</span>{/if}</p>{/if}
{if $customtag.attr.rating|ne( '' )}<p class="exp-cm__rating"><meter class="exp-cm__meter" min="0" max="5" value="{$customtag.attr.rating}" aria-hidden="true"></meter> <span>{'%1 out of 5'|i18n( 'design/standard/content/datatype/customtag', , hash( '%1', $customtag.attr.rating ) )}</span></p>{/if}
{if or( $customtag.attr.date|ne( '' ), $customtag.attr.item|ne( '' ) )}<dl class="exp-cm__facts">{if $customtag.attr.date|ne( '' )}<div class="exp-cm__fact"><dt>{'Date'|i18n( 'design/standard/content/datatype/customtag' )}</dt><dd><time datetime="{$customtag.attr.date}">{$customtag.value.date.timestamp|l10n( 'shortdate' )}</time></dd></div>{/if}{if $customtag.attr.item|ne( '' )}<div class="exp-cm__fact"><dt>{'Reviewed product'|i18n( 'design/standard/content/datatype/customtag' )}</dt><dd>{$customtag.attr.item}</dd></div>{/if}</dl>{/if}
{if $content|trim|ne( '' )}<div class="exp-cm__body">{$content}</div>{/if}
</article>{$customtag.jsonld}{$customtag.assets}
