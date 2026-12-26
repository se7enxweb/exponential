{* Library tag content_statistics (content.ini [content_statistics], data family): A table of how many content objects of each class lie below a folder, such as articles, images and files.
   Values come from $customtag, escaped (doc/eng-us/reference/custom-tags/data/content_statistics.md). Override per design. *}
<figure class="exp-tag exp-tag-content-statistics exp-tag-data exp-tag-data--table" data-exp-tag="content_statistics"{if $customtag.attr.title|ne( '' )} aria-labelledby="{$customtag.id}"{/if}>
{if $customtag.attr.title|ne( '' )}<figcaption class="exp-tag-data__title" id="{$customtag.id}">{$customtag.attr.title}</figcaption>{/if}
{def $cl_cls=array() $cl_nodes=array() $cl_p=hash()}{foreach $customtag.value.classes|explode( ',' ) as $cl_c}{if $cl_c|trim|ne( '' )}{set $cl_cls=$cl_cls|append( $cl_c|trim )}{/if}{/foreach}{def $cs_total=0 $cs_c=0}<table class="exp-tag-data__table"><thead><tr><th scope="col">{'Type'|i18n( 'content/customtags' )}</th><th scope="col">{'Count'|i18n( 'content/customtags' )}</th></tr></thead><tbody>
{foreach $cl_cls as $cs_cls}{set $cs_c=0}{if $customtag.value.node}{set $cs_c=fetch( 'content', 'tree_count', hash( 'parent_node_id', $customtag.value.node, 'class_filter_type', 'include', 'class_filter_array', array( $cs_cls ), 'main_node_only', true() ) )}{/if}{set $cs_total=sum( $cs_total, $cs_c )}<tr><th scope="row">{$cs_cls|wash}</th><td>{$cs_c|wash}</td></tr>
{/foreach}</tbody><tfoot><tr><th scope="row">{'Total'|i18n( 'content/customtags' )}</th><td>{$cs_total|wash}</td></tr></tfoot></table>{undef}
</figure>{$customtag.assets}
