{* Library tag glossary_entry (content.ini [glossary_entry], data family): One term of a glossary with its definition, abbreviation and other names.
   Values come from $customtag, escaped (doc/eng-us/reference/custom-tags/data/glossary_entry.md). Override per design. *}
<div class="exp-tag exp-tag-glossary-entry exp-tag-data exp-tag-data--entry" data-exp-tag="glossary_entry" itemprop="hasDefinedTerm" itemscope itemtype="https://schema.org/DefinedTerm" id="term-{$customtag.attr.term|downcase|explode( ' ' )|implode( '-' )}">
<p class="exp-tag-data__title"><dfn itemprop="name">{$customtag.attr.term}</dfn>{if $customtag.attr.abbreviation|ne( '' )} (<abbr>{$customtag.attr.abbreviation}</abbr>){/if}</p>
{if $customtag.attr.also|ne( '' )}<p class="exp-tag-data__when">{$customtag.attr.also}</p>{/if}<div class="exp-tag-data__body" itemprop="description">{$content}</div>
</div>{$customtag.assets}
