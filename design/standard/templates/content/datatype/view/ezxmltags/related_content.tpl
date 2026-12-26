{* Library tag related_content (content.ini [related_content], data family): Lists the content an object links to through its relations, such as further reading chosen by the editor.
   Values come from $customtag, escaped (doc/eng-us/reference/custom-tags/data/related_content.md). Override per design. *}
<section class="exp-tag exp-tag-related-content exp-tag-data exp-tag-data--list{if $customtag.attr.layout|ne( '' )} exp-tag-related-content--{$customtag.attr.layout}{/if}" data-exp-tag="related_content"{if $customtag.attr.title|ne( '' )} aria-labelledby="{$customtag.id}"{/if}>
{if $customtag.attr.title|ne( '' )}<h3 class="exp-tag-data__title" id="{$customtag.id}">{$customtag.attr.title}</h3>{/if}
{def $cl_nodes=array() $cl_obj=false()}{if and( $customtag.value.node, fetch( 'customtag', 'content_available' ) )}{set $cl_obj=fetch( 'content', 'node', hash( 'node_id', $customtag.value.node ) )}{/if}
{if $cl_obj}{foreach fetch( 'content', 'related_objects', hash( 'object_id', $cl_obj.contentobject_id, 'all_relations', true() ) ) as $cl_o max $customtag.value.limit}{if $cl_o.main_node}{set $cl_nodes=$cl_nodes|append( $cl_o.main_node )}{/if}{/foreach}{/if}
{include uri='design:content/datatype/view/ezxmltags/customtag/data/content_items.tpl' customtag=$customtag nodes=$cl_nodes layout=$customtag.value.layout show_date=$customtag.value.show_date show_intro=$customtag.value.show_intro show_author=false() date_field='published'}
{if $content|trim|ne( '' )}<div class="exp-tag-data__note">{$content}</div>{/if}{undef $cl_nodes $cl_obj}
</section>{$customtag.assets}
