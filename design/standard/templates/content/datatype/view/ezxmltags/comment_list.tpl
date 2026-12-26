{* Library tag comment_list (content.ini [comment_list], data family): Lists the comments stored below a page, oldest first, with author and date.
   Values come from $customtag, escaped (doc/eng-us/reference/custom-tags/data/comment_list.md). Override per design. *}
<section class="exp-tag exp-tag-comment-list exp-tag-data exp-tag-data--list" data-exp-tag="comment_list"{if $customtag.attr.title|ne( '' )} aria-labelledby="{$customtag.id}"{/if}>
{if $customtag.attr.title|ne( '' )}<h3 class="exp-tag-data__title" id="{$customtag.id}">{$customtag.attr.title}</h3>{/if}
{def $cl_cls=array() $cl_nodes=array() $cl_p=hash()}{foreach $customtag.value.classes|explode( ',' ) as $cl_c}{if $cl_c|trim|ne( '' )}{set $cl_cls=$cl_cls|append( $cl_c|trim )}{/if}{/foreach}{set $cl_p=hash( 'parent_node_id', $customtag.value.node, 'limit', $customtag.value.limit, 'sort_by', array( 'published', true() ), 'class_filter_type', 'include', 'class_filter_array', array( 'comment' ) )}{if $cl_cls|count}{set $cl_p=$cl_p|merge( hash( 'class_filter_type', 'include', 'class_filter_array', $cl_cls ) )}{/if}{if and( $customtag.value.node, fetch( 'customtag', 'content_available' ) )}{set $cl_nodes=fetch( 'content', 'list', $cl_p )}{/if}
{include uri='design:content/datatype/view/ezxmltags/customtag/data/content_items.tpl' customtag=$customtag nodes=$cl_nodes layout='list' show_date=true() show_intro=false() show_author=true() date_field='published'}
{if $content|trim|ne( '' )}<div class="exp-tag-data__note">{$content}</div>{/if}{undef $cl_cls $cl_nodes $cl_p}
</section>{$customtag.assets}
