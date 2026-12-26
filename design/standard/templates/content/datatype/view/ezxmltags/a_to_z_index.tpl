{* Library tag a_to_z_index (content.ini [a_to_z_index], data family): Lists the content below a folder alphabetically under its first letter, such as a lexicon or a staff directory.
   Values come from $customtag, escaped (doc/eng-us/reference/custom-tags/data/a_to_z_index.md). Override per design. *}
<nav class="exp-tag exp-tag-a-to-z-index exp-tag-data exp-tag-data--list" data-exp-tag="a_to_z_index"{if $customtag.attr.title|ne( '' )} aria-labelledby="{$customtag.id}"{/if} aria-labelledby="{$customtag.id}">
{if $customtag.attr.title|ne( '' )}<h3 class="exp-tag-data__title" id="{$customtag.id}">{$customtag.attr.title}</h3>{/if}
{def $cl_cls=array() $cl_nodes=array() $cl_p=hash()}{foreach $customtag.value.classes|explode( ',' ) as $cl_c}{if $cl_c|trim|ne( '' )}{set $cl_cls=$cl_cls|append( $cl_c|trim )}{/if}{/foreach}{set $cl_p=hash( 'parent_node_id', $customtag.value.node, 'limit', $customtag.value.limit, 'sort_by', array( 'name', true() ) )}{if $cl_cls|count}{set $cl_p=$cl_p|merge( hash( 'class_filter_type', 'include', 'class_filter_array', $cl_cls ) )}{/if}{if and( $customtag.value.node, fetch( 'customtag', 'content_available' ) )}{set $cl_nodes=fetch( 'content', 'list', $cl_p )}{/if}
{include uri='design:content/datatype/view/ezxmltags/customtag/data/content_items.tpl' customtag=$customtag nodes=$cl_nodes layout='index' show_date=false() show_intro=false() show_author=false() date_field='published'}
{if $content|trim|ne( '' )}<div class="exp-tag-data__note">{$content}</div>{/if}{undef $cl_cls $cl_nodes $cl_p}
</nav>{$customtag.assets}
