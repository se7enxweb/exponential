{* Library tag stock_quote (content.ini [stock_quote], data family): The price of a share or index at a time with its change, stated by hand from a source, such as in an investor news item.
   Values come from $customtag, escaped (doc/eng-us/reference/custom-tags/data/stock_quote.md). Override per design. *}
<section class="exp-tag exp-tag-stock-quote exp-tag-data exp-tag-data--card" data-exp-tag="stock_quote"{if $customtag.attr.title|ne( '' )} aria-labelledby="{$customtag.id}"{/if}>
{if $customtag.attr.title|ne( '' )}<h3 class="exp-tag-data__title" id="{$customtag.id}">{$customtag.attr.title}</h3>{/if}
{if or( $customtag.attr.symbol|ne( '' ), $customtag.attr.exchange|ne( '' ), $customtag.attr.price|ne( '' ), $customtag.attr.currency|ne( '' ), $customtag.attr.change|ne( '' ), $customtag.attr.as_of|ne( '' ) )}<dl class="exp-tag-data__fields">
{if $customtag.attr.symbol|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--symbol"><dt>{'Symbol'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.symbol}</dd></div>{/if}
{if $customtag.attr.exchange|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--exchange"><dt>{'Exchange'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.exchange}</dd></div>{/if}
{if $customtag.attr.price|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--price"><dt>{'Price'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.price}</dd></div>{/if}
{if $customtag.attr.currency|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--currency"><dt>{'Currency'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.currency}</dd></div>{/if}
{if $customtag.attr.change|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--change"><dt>{'Change'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.change} {'%'|i18n( 'content/customtags' )}</dd></div>{/if}
{if $customtag.attr.as_of|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--as-of"><dt>{'As of'|i18n( 'content/customtags' )}</dt><dd><time datetime="{$customtag.attr.as_of}">{$customtag.value.as_of.timestamp|l10n( 'shortdate' )}</time></dd></div>{/if}
</dl>{/if}
<div class="exp-tag-data__body">{$content}</div>
</section>{$customtag.assets}
