{* Library tag popular_content (content.ini [popular_content], data family): Lists the most viewed content of a section of the site, from the view counter.
   Values come from $customtag, escaped (doc/eng-us/reference/custom-tags/data/popular_content.md). Override per design. *}
<section class="exp-tag exp-tag-popular-content exp-tag-data exp-tag-data--list{if $customtag.attr.layout|ne( '' )} exp-tag-popular-content--{$customtag.attr.layout}{/if}" data-exp-tag="popular_content"{if $customtag.attr.title|ne( '' )} aria-labelledby="{$customtag.id}"{/if}>
{if $customtag.attr.title|ne( '' )}<h3 class="exp-tag-data__title" id="{$customtag.id}">{$customtag.attr.title}</h3>{/if}
{def $cl_nodes=array()}{if and( $customtag.value.node, fetch( 'customtag', 'content_available' ) )}{set $cl_nodes=fetch( 'content', 'view_top_list', hash( 'limit', $customtag.value.limit, 'offset', 0, 'section_id', false() ) )}{/if}
{include uri='design:content/datatype/view/ezxmltags/customtag/data/content_items.tpl' customtag=$customtag nodes=$cl_nodes layout=$customtag.value.layout show_date=$customtag.value.show_date show_intro=false() show_author=false() date_field='published'}
{if $content|trim|ne( '' )}<div class="exp-tag-data__note">{$content}</div>{/if}{undef $cl_nodes}
</section>{$customtag.assets}
