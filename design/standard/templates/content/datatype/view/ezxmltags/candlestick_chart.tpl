{* Library tag candlestick_chart (content.ini [candlestick_chart], data family): Shows the opening, highest, lowest and closing value of a price for each period.
   Values come from $customtag, escaped (doc/eng-us/reference/custom-tags/data/candlestick_chart.md). Override per design. *}
<figure class="exp-tag exp-tag-candlestick-chart exp-tag-data exp-tag-data--chart" data-exp-tag="candlestick_chart"{if $customtag.attr.title|ne( '' )} aria-labelledby="{$customtag.id}"{/if}>
{if $customtag.attr.title|ne( '' )}<figcaption class="exp-tag-data__title" id="{$customtag.id}">{$customtag.attr.title}</figcaption>{/if}
{include uri='design:content/datatype/view/ezxmltags/customtag/data/chart.tpl' customtag=$customtag mode='vbar' layout='candle' style='bar' dataonly=false()}
{if $content|trim|ne( '' )}<div class="exp-tag-data__note">{$content}</div>{/if}
</figure>{$customtag.assets}
