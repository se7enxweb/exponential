{* Library tag data_table (content.ini [data_table], data family): A table of rows and columns from typed data or a source, which readers can sort and filter.
   Values come from $customtag, escaped (doc/eng-us/reference/custom-tags/data/data_table.md). Override per design. *}
<figure class="exp-tag exp-tag-data-table exp-tag-data exp-tag-data--table" data-exp-tag="data_table"{if $customtag.attr.title|ne( '' )} aria-labelledby="{$customtag.id}"{/if} {if $customtag.value.sortable} data-exp-sortable="1"{/if}{if $customtag.value.filterable} data-exp-filterable="1" data-exp-filter-label="{'Filter the table'|i18n( 'content/customtags' )|wash}"{/if}>
{if $customtag.attr.title|ne( '' )}<figcaption class="exp-tag-data__title" id="{$customtag.id}">{$customtag.attr.title}</figcaption>{/if}
{include uri='design:content/datatype/view/ezxmltags/customtag/data/chart.tpl' customtag=$customtag mode='table' layout='single' style='bar' dataonly=true()}
{if $content|trim|ne( '' )}<div class="exp-tag-data__note">{$content}</div>{/if}
</figure>{$customtag.assets}
