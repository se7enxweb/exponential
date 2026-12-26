{* Library tag legislation_reference (content.ini [legislation_reference], data family): An inline reference to a law or regulation and its section, such as § 5 TMG or Art. 6 GDPR, linked to its official text.
   Values come from $customtag, escaped (doc/eng-us/reference/custom-tags/data/legislation_reference.md). Override per design. *}
<span class="exp-tag exp-tag-legislation-reference exp-tag-data exp-tag-data--inline" data-exp-tag="legislation_reference">
{if $customtag.attr.url|ne( '' )}<a href="{$customtag.attr.url}" rel="noopener"{if $customtag.attr.full_name|ne( '' )} title="{$customtag.attr.full_name}"{/if}>{if $customtag.attr.section|ne( '' )}{$customtag.attr.section} {/if}{$customtag.attr.act}</a>{else}<cite{if $customtag.attr.full_name|ne( '' )} title="{$customtag.attr.full_name}"{/if}>{if $customtag.attr.section|ne( '' )}{$customtag.attr.section} {/if}{$customtag.attr.act}</cite>{/if}
</span>{$customtag.assets}
