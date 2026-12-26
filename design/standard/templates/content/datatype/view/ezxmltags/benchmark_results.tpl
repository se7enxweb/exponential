{* Library tag benchmark_results (content.ini [benchmark_results], data family): Compares measured results of systems or versions as bars, stating whether higher or lower is better.
   Values come from $customtag, escaped (doc/eng-us/reference/custom-tags/data/benchmark_results.md). Override per design. *}
<figure class="exp-tag exp-tag-benchmark-results exp-tag-data exp-tag-data--chart" data-exp-tag="benchmark_results"{if $customtag.attr.title|ne( '' )} aria-labelledby="{$customtag.id}"{/if}>
{if $customtag.attr.title|ne( '' )}<figcaption class="exp-tag-data__title" id="{$customtag.id}">{$customtag.attr.title}</figcaption>{/if}
{include uri='design:content/datatype/view/ezxmltags/customtag/data/chart.tpl' customtag=$customtag mode='hbar' layout='single' style='bar' dataonly=false()}
<p class="exp-tag-data__note">{if $customtag.value.better|eq( 'lower' )}{'Lower is better.'|i18n( 'content/customtags' )}{else}{'Higher is better.'|i18n( 'content/customtags' )}{/if}{if $customtag.attr.method|ne( '' )} {$customtag.attr.method}{/if}</p>
{if $content|trim|ne( '' )}<div class="exp-tag-data__note">{$content}</div>{/if}
</figure>{$customtag.assets}
