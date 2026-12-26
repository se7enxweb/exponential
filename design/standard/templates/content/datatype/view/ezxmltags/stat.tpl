{* Library tag stat (content.ini [stat], data family): One figure with its label and source, such as a population or a share, typed or read from a data source.
   Values come from $customtag, escaped (doc/eng-us/reference/custom-tags/data/stat.md). Override per design. *}
<figure class="exp-tag exp-tag-stat exp-tag-data exp-tag-data--card" data-exp-tag="stat">
{def $sv=$customtag.attr.value}{if $customtag.value.source|ne( '' )}{def $sf=fetch( 'customtag', 'data', hash( 'url', $customtag.value.source, 'format', $customtag.value.format, 'path', $customtag.value.path ) )}{if $sf.value|ne( '' )}{set $sv=$sf.value|wash}{/if}{undef $sf}{/if}
<span class="exp-tag-data__figure">{$sv}</span><figcaption class="exp-tag-data__caption">{$customtag.attr.label}{if $customtag.attr.source_name|ne( '' )} <span class="exp-tag-data__asof">({'Source'|i18n( 'content/customtags' )}: {$customtag.attr.source_name})</span>{/if}</figcaption>{undef $sv}
</figure>{$customtag.assets}
