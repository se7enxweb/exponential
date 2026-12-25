{* The page a layout set (/layout/set/print|opml|outline/<path>) prints or outlines: on a site with Exponential
   Layouts, a page whose layout has blocks is drawn from the layout's zones and blocks, as the design's pagelayout
   draws it (layout.ini [LayoutSetSettings] PageLayoutTemplate, design:explayouts/layout.tpl), without the zones of
   the site's header and footer (LinkedZones, ExcludeZones[]); every other page is its content view.
   fetch( 'layout', 'page_layout' ) is false without the extension, so a site without it gets the content view.
   A page whose layout gave no body for a moment (a block or the layout itself could not be loaded: a database or
   cluster file system that did not answer) is drawn once more without the cache-block, then shown as its content
   view, and is never kept: not in the cache-block ({cache_until( 0 )}) and not in the caches in front of the site
   (fetch( 'layout', 'page_not_kept' )), so an empty sheet is not served for the lifetime of a cache.
   Parameters: module_result, layout_set (print, opml, outline: its settings, and its links are full addresses or not). Guide: doc/eng-us/guides/layout-sets.md, "Exponential Layouts pages" *}
{def $lsb_set = cond( is_set( $layout_set ), $layout_set, '' )
     $lsb_node_id = cond( and( is_set( $module_result.node_id ), $module_result.node_id ), $module_result.node_id|int, 0 )
     $lsb_view_mode = 'full'
     $lsb_layout = false()}
{if and( is_set( $module_result.content_info ), is_array( $module_result.content_info ), is_set( $module_result.content_info.viewmode ) )}{set $lsb_view_mode = $module_result.content_info.viewmode}{/if}
{if and( $lsb_node_id|gt( 0 ), is_set( $module_result.errorNumber )|not )}{set $lsb_layout = fetch( 'layout', 'page_layout', hash( 'node_id', $lsb_node_id, 'view_mode', $lsb_view_mode, 'layout_set', $lsb_set, 'values', false() ) )}{/if}
{if $lsb_layout}{def $lsb_user = fetch( 'user', 'current_user' )
                     $lsb_template = ezini( 'LayoutSetSettings', 'PageLayoutTemplate', 'layout.ini' )
                     $lsb_body = ''}{*
*}{set-block variable=$lsb_body}{cache-block keys=array( 'layout-set-page', $lsb_set, $lsb_layout.id, $lsb_node_id, $module_result.content|md5, $lsb_user.role_id_list|implode( ',' ), $lsb_user.limited_assignment_value_list|implode( ',' ), $lsb_user.is_logged_in )}{*
*}{set $lsb_layout = fetch( 'layout', 'page_layout', hash( 'node_id', $lsb_node_id, 'view_mode', $lsb_view_mode, 'layout_set', $lsb_set ) )}{*
*}{if $lsb_layout}{include uri=$lsb_template layout=$lsb_layout module_result=$module_result}{else}{cache_until( 0 )}{/if}{*
*}{/cache-block}{/set-block}{*
*}{if $lsb_body|trim|eq( '' )}{*
    *}{set $lsb_layout = fetch( 'layout', 'page_layout', hash( 'node_id', $lsb_node_id, 'view_mode', $lsb_view_mode, 'layout_set', $lsb_set ) )}{*
    *}{if $lsb_layout}{set-block variable=$lsb_body}{include uri=$lsb_template layout=$lsb_layout module_result=$module_result}{/set-block}{/if}{*
    *}{if $lsb_body|trim|eq( '' )}{def $lsb_not_kept = fetch( 'layout', 'page_not_kept', hash( 'node_id', $lsb_node_id, 'layout_set', $lsb_set ) )}{undef $lsb_not_kept}{set $lsb_body = $module_result.content}{/if}{*
*}{/if}{$lsb_body}{undef $lsb_user $lsb_template $lsb_body}{else}{$module_result.content}{/if}
{undef $lsb_set $lsb_node_id $lsb_view_mode $lsb_layout}
