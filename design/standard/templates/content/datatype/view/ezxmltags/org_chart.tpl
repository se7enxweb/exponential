{* Library tag org_chart (content.ini [org_chart], data family): Shows the structure of an organization as a tree of boxes drawn from a nested list.
   Values come from $customtag, escaped (doc/eng-us/reference/custom-tags/data/org_chart.md). Override per design. *}
<figure class="exp-tag exp-tag-org-chart exp-tag-data exp-tag-data--chart" data-exp-tag="org_chart"{if $customtag.attr.title|ne( '' )} aria-labelledby="{$customtag.id}"{/if}>
{if $customtag.attr.title|ne( '' )}<figcaption class="exp-tag-data__title" id="{$customtag.id}">{$customtag.attr.title}</figcaption>{/if}
<div class="exp-tag-data__tree">{$content}</div>
</figure>{$customtag.assets}
