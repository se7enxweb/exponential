{* Library tag data_download (content.ini [data_download], data family): A file of a dataset to download, with its format and size, marked up as a schema.org DataDownload.
   Values come from $customtag, escaped (doc/eng-us/reference/custom-tags/data/data_download.md). Override per design. *}
<p class="exp-tag exp-tag-data-download exp-tag-data exp-tag-data--entry" data-exp-tag="data_download"{if $customtag.attr.title|ne( '' )} aria-labelledby="{$customtag.id}"{/if}>
<a class="exp-tag-data__download" href="{$customtag.attr.url}" download><span aria-hidden="true">&#8681;</span> {$customtag.attr.title}</a> <span class="exp-tag-data__badge">{$customtag.value.format|upcase|wash}</span>{if $customtag.attr.size|ne( '' )} <span class="exp-tag-data__asof">{$customtag.attr.size}</span>{/if}
</p>{$customtag.jsonld}{$customtag.assets}
