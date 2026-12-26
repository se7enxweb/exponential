{* Library tag keyword_list (content.ini [keyword_list], data family): Lists the keywords used in content, from the keyword field, each linked to the content that carries it.
   Values come from $customtag, escaped (doc/eng-us/reference/custom-tags/data/keyword_list.md). Override per design. *}
<nav class="exp-tag exp-tag-keyword-list exp-tag-data exp-tag-data--list" data-exp-tag="keyword_list"{if $customtag.attr.title|ne( '' )} aria-labelledby="{$customtag.id}"{/if} aria-labelledby="{$customtag.id}">
{if $customtag.attr.title|ne( '' )}<h3 class="exp-tag-data__title" id="{$customtag.id}">{$customtag.attr.title}</h3>{/if}
{def $kl_words=array() $kl_seen=array()}{if fetch( 'customtag', 'content_available' )}{set $kl_words=fetch( 'content', 'keyword', hash( 'alphabet', $customtag.attr.letter, 'limit', $customtag.value.limit, 'parent_node_id', cond( $customtag.value.node, $customtag.value.node, 1 ) ) )}{/if}
{if $kl_words|count}<ul class="exp-tag-data__words">{foreach $kl_words as $kl_w}{if $kl_seen|contains( $kl_w.keyword )|not}{set $kl_seen=$kl_seen|append( $kl_w.keyword )}<li><a href={concat( '/content/keyword/', $kl_w.keyword|urlencode )|ezurl}>{$kl_w.keyword|wash}</a></li>{/if}{/foreach}</ul>{else}<p class="exp-tag-data__empty">{'Nothing to show yet.'|i18n( 'content/customtags' )}</p>{/if}{undef $kl_words $kl_seen}
</nav>{$customtag.assets}
