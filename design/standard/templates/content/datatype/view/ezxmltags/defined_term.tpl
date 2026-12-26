{* Library tag defined_term (content.ini [defined_term], data family): Marks the place in the text where a term is defined, optionally linked to its glossary page.
   Values come from $customtag, escaped (doc/eng-us/reference/custom-tags/data/defined_term.md). Override per design. *}
<dfn class="exp-tag exp-tag-defined-term exp-tag-data exp-tag-data--inline" data-exp-tag="defined_term">
{if and( $customtag.value.node, fetch( 'customtag', 'content_available' ) )}{def $dt_n=fetch( 'content', 'node', hash( 'node_id', $customtag.value.node ) )}{if $dt_n}<a href={concat( $dt_n.url_alias, '#term-', $customtag.attr.term|downcase|explode( ' ' )|implode( '-' ) )|ezurl}>{$content}</a>{else}{$content}{/if}{undef $dt_n}{else}{$content}{/if}
</dfn>{$customtag.assets}
