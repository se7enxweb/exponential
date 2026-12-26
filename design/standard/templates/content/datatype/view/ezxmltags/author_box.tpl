{* Library tag author_box (content.ini [author_box], data family): Shows the author of a page with name, picture and short biography, from the user account, and links to their other articles.
   Values come from $customtag, escaped (doc/eng-us/reference/custom-tags/data/author_box.md). Override per design. *}
<aside class="exp-tag exp-tag-author-box exp-tag-data exp-tag-data--card" data-exp-tag="author_box" itemscope itemtype="https://schema.org/Person">
{def $ab_n=false()}{if and( $customtag.value.node, fetch( 'customtag', 'content_available' ) )}{set $ab_n=fetch( 'content', 'node', hash( 'node_id', $customtag.value.node ) )}{/if}
<p class="exp-tag-data__caption">{'Written by'|i18n( 'content/customtags' )}</p>
{if $ab_n}{if and( is_set( $ab_n.data_map.image ), $ab_n.data_map.image.has_content )}<img class="exp-tag-data__portrait" src={$ab_n.data_map.image.content.small.url|ezroot} alt="" width="{$ab_n.data_map.image.content.small.width}" height="{$ab_n.data_map.image.content.small.height}" itemprop="image">{/if}
<p class="exp-tag-data__title"><a href={$ab_n.url_alias|ezurl} itemprop="url"><span itemprop="name">{$ab_n.name|wash}</span></a></p>{/if}
{if $customtag.attr.role|ne( '' )}<p class="exp-tag-data__when" itemprop="jobTitle">{$customtag.attr.role}</p>{/if}
<div class="exp-tag-data__body" itemprop="description">{$content}</div>{undef $ab_n}
</aside>{$customtag.assets}
