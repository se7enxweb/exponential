{* Library tag data_source (content.ini [data_source], data family): Names the source of the data shown nearby, with its publisher, address and the date it was retrieved.
   Values come from $customtag, escaped (doc/eng-us/reference/custom-tags/data/data_source.md). Override per design. *}
<p class="exp-tag exp-tag-data-source exp-tag-data exp-tag-data--record" data-exp-tag="data_source">
{'Source'|i18n( 'content/customtags' )}: {if $customtag.attr.url|ne( '' )}<a href="{$customtag.attr.url}" rel="noopener">{$customtag.attr.name}</a>{else}{$customtag.attr.name}{/if}{if $customtag.attr.dataset|ne( '' )}, {$customtag.attr.dataset}{/if}{if $customtag.attr.retrieved|ne( '' )} ({'Retrieved %date'|i18n( 'content/customtags', , hash( '%date', $customtag.value.retrieved.timestamp|l10n( 'shortdate' ) ) )}){/if}
</p>{$customtag.assets}
