{* Library tag bar_chart (content.ini [bar_chart], data family): Compares values across categories as bars, one or more series, side by side or stacked.
   Values come from $customtag, escaped (doc/eng-us/reference/custom-tags/data/bar_chart.md). Override per design. *}
<figure class="exp-tag exp-tag-bar-chart exp-tag-data exp-tag-data--chart" data-exp-tag="bar_chart"{if $customtag.attr.title|ne( '' )} aria-labelledby="{$customtag.id}"{/if}>
{if $customtag.attr.title|ne( '' )}<figcaption class="exp-tag-data__title" id="{$customtag.id}">{$customtag.attr.title}</figcaption>{/if}
{include uri='design:content/datatype/view/ezxmltags/customtag/data/chart.tpl' customtag=$customtag mode=cond( $customtag.value.orientation|eq( 'vertical' ), 'vbar', 'hbar' ) layout=$customtag.value.layout style=$customtag.value.style dataonly=false()}
{if $content|trim|ne( '' )}<div class="exp-tag-data__note">{$content}</div>{/if}
</figure>{$customtag.assets}
