{* Library tag standard_reference (content.ini [standard_reference], data family): An inline reference to a technical standard such as ISO 9001:2015 or EN 301 549, with its title and status.
   Values come from $customtag, escaped (doc/eng-us/reference/custom-tags/data/standard_reference.md). Override per design. *}
<span class="exp-tag exp-tag-standard-reference exp-tag-data exp-tag-data--inline" data-exp-tag="standard_reference">
{if $customtag.attr.url|ne( '' )}<a href="{$customtag.attr.url}" rel="noopener"{if $customtag.attr.title|ne( '' )} title="{$customtag.attr.title}"{/if}>{$customtag.attr.number}</a>{else}<cite{if $customtag.attr.title|ne( '' )} title="{$customtag.attr.title}"{/if}>{$customtag.attr.number}</cite>{/if}{if $customtag.value.status|ne( 'current' )} <span class="exp-tag-data__badge">{if $customtag.value.status|eq( 'draft' )}{'Draft'|i18n( 'content/customtags' )}{else}{'Withdrawn'|i18n( 'content/customtags' )}{/if}</span>{/if}
</span>{$customtag.assets}
