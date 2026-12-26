{* Library tag glossary (content.ini [glossary], data family): A list of terms with their definitions, marked up as a schema.org DefinedTermSet.
   Values come from $customtag, escaped (doc/eng-us/reference/custom-tags/data/glossary.md). Override per design. *}
<section class="exp-tag exp-tag-glossary exp-tag-data exp-tag-data--entries" data-exp-tag="glossary"{if $customtag.attr.title|ne( '' )} aria-labelledby="{$customtag.id}"{/if} itemscope itemtype="https://schema.org/DefinedTermSet">
{if $customtag.attr.title|ne( '' )}<h3 class="exp-tag-data__title" id="{$customtag.id}" itemprop="name">{$customtag.attr.title}</h3>{/if}
<div class="exp-tag-data__body">{$content}</div>
</section>{$customtag.assets}
