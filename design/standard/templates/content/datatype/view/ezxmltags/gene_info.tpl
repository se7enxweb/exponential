{* Library tag gene_info (content.ini [gene_info], data family): The key data of a gene: symbol, full name, organism, chromosome location and the protein it encodes, marked up as a schema.org Gene.
   Values come from $customtag, escaped (doc/eng-us/reference/custom-tags/data/gene_info.md). Override per design. *}
<article class="exp-tag exp-tag-gene-info exp-tag-data exp-tag-data--card" data-exp-tag="gene_info"{if $customtag.attr.title|ne( '' )} aria-labelledby="{$customtag.id}"{/if} itemscope itemtype="https://schema.org/Gene">
{if $customtag.attr.title|ne( '' )}<h3 class="exp-tag-data__title" id="{$customtag.id}" itemprop="alternateName">{$customtag.attr.title}</h3>{/if}
{if or( $customtag.attr.symbol|ne( '' ), $customtag.attr.organism|ne( '' ), $customtag.attr.location|ne( '' ), $customtag.attr.protein|ne( '' ), $customtag.attr.identifier|ne( '' ) )}<dl class="exp-tag-data__fields">
{if $customtag.attr.symbol|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--symbol"><dt>{'Symbol'|i18n( 'content/customtags' )}</dt><dd itemprop="name">{$customtag.attr.symbol}</dd></div>{/if}
{if $customtag.attr.organism|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--organism"><dt>{'Organism'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.organism}</dd></div>{/if}
{if $customtag.attr.location|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--location"><dt>{'Location'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.location}</dd></div>{/if}
{if $customtag.attr.protein|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--protein"><dt>{'Encodes'|i18n( 'content/customtags' )}</dt><dd itemprop="encodesBioChemEntity">{$customtag.attr.protein}</dd></div>{/if}
{if $customtag.attr.identifier|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--identifier"><dt>{'Database id'|i18n( 'content/customtags' )}</dt><dd itemprop="identifier">{$customtag.attr.identifier}</dd></div>{/if}
</dl>{/if}
<div class="exp-tag-data__body">{$content}</div>
</article>{$customtag.assets}
