{* Library tag editorial_rating (content.ini [editorial_rating]). The rating of a product by the editors, with an overall score and room for criteria.
   Commerce family layout (stylesheets/customtags/commerce.css); every value comes escaped from $customtag.
   Override this template per design. *}
<section class="exp-tag exp-tag-editorial-rating exp-cm exp-cm--block" data-exp-tag="editorial_rating">
{if $customtag.attr.author|ne( '' )}<p class="exp-cm__attribution">{if $customtag.attr.author|ne( '' )}<span class="exp-cm__author">{$customtag.attr.author}</span>{/if}</p>{/if}
{if $customtag.attr.rating|ne( '' )}<p class="exp-cm__rating"><meter class="exp-cm__meter" min="0" max="5" value="{$customtag.attr.rating}" aria-hidden="true"></meter> <span>{'%1 out of 5'|i18n( 'design/standard/content/datatype/customtag', , hash( '%1', $customtag.attr.rating ) )}</span></p>{/if}
{if or( $customtag.attr.item|ne( '' ), $customtag.attr.date|ne( '' ) )}<dl class="exp-cm__facts">{if $customtag.attr.item|ne( '' )}<div class="exp-cm__fact"><dt>{'Reviewed product'|i18n( 'design/standard/content/datatype/customtag' )}</dt><dd>{$customtag.attr.item}</dd></div>{/if}{if $customtag.attr.date|ne( '' )}<div class="exp-cm__fact"><dt>{'Date'|i18n( 'design/standard/content/datatype/customtag' )}</dt><dd><time datetime="{$customtag.attr.date}">{$customtag.value.date.timestamp|l10n( 'shortdate' )}</time></dd></div>{/if}</dl>{/if}
{if $content|trim|ne( '' )}<div class="exp-cm__body">{$content}</div>{/if}
</section>{$customtag.jsonld}{$customtag.assets}
