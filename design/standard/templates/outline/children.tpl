{* The pages under a node as outline items (the outline browser, /layout/set/outline/<path>; templates/outline_pagelayout.tpl).
   Parameters: $node (the parent), $depth (1 for the pages right under the page shown). Every page gets a wedge
   (down to MaxSubtreeDepth page levels): it opens into the page's own outline and the pages under it, loaded from
   /layout/set/outline/<its path>/(fragment)/children/(depth)/<depth + 1>. Without JavaScript it links to its own outline.
   layout.ini [outline]: ChildLimit, MaxSubtreeDepth, SubtreeClassFilterType, SubtreeClasses[], DateFormat.
   Override it in a design extension like any template; keep the classes exp-outline__* (javascript/exp-outline.js). *}
{def $o_limit = ezini( 'outline', 'ChildLimit', 'layout.ini' )|int
     $o_max_depth = ezini( 'outline', 'MaxSubtreeDepth', 'layout.ini' )|int
     $o_filter = hash( 'parent_node_id', $node.node_id, 'sort_by', $node.sort_array, 'limit', $o_limit )
     $o_count_filter = hash( 'parent_node_id', $node.node_id )
     $o_children = array()
     $o_count = 0}
{if ezini( 'outline', 'SubtreeClasses', 'layout.ini' )|count}
    {set $o_filter = $o_filter|merge( hash( 'class_filter_type', ezini( 'outline', 'SubtreeClassFilterType', 'layout.ini' ), 'class_filter_array', ezini( 'outline', 'SubtreeClasses', 'layout.ini' ) ) )
         $o_count_filter = $o_count_filter|merge( hash( 'class_filter_type', ezini( 'outline', 'SubtreeClassFilterType', 'layout.ini' ), 'class_filter_array', ezini( 'outline', 'SubtreeClasses', 'layout.ini' ) ) )}
{/if}
{set $o_children = fetch( 'content', 'list', $o_filter )
     $o_count = fetch( 'content', 'list_count', $o_count_filter )}
{foreach $o_children as $o_child}
<li class="exp-outline__item exp-outline__item--node">{if $depth|lt( $o_max_depth )}<details class="exp-outline__details" data-exp-outline-src={concat( '/layout/set/outline/', $o_child.url_alias, '/(fragment)/children/(depth)/', $depth|inc )|ezurl}><summary class="exp-outline__row"><a class="exp-outline__link" href={$o_child.url_alias|ezurl}>{$o_child.name|wash}</a> <time class="exp-outline__date" datetime="{$o_child.object.published|datetime( 'custom', '%c' )|wash}">{$o_child.object.published|datetime( 'custom', ezini( 'outline', 'DateFormatTemplate', 'layout.ini' ) )|wash}</time></summary><ul class="exp-outline__group"><li class="exp-outline__item"><div class="exp-outline__row"><a class="exp-outline__link" href={concat( '/layout/set/outline/', $o_child.url_alias )|ezurl}>{'The outline of this page'|i18n( 'design/standard/outline' )}</a></div></li></ul></details>{else}<div class="exp-outline__row"><a class="exp-outline__link" href={$o_child.url_alias|ezurl}>{$o_child.name|wash}</a> <time class="exp-outline__date" datetime="{$o_child.object.published|datetime( 'custom', '%c' )|wash}">{$o_child.object.published|datetime( 'custom', ezini( 'outline', 'DateFormatTemplate', 'layout.ini' ) )|wash}</time></div>{/if}</li>
{/foreach}
{if $o_count|gt( $o_children|count )}
<li class="exp-outline__item exp-outline__item--more"><div class="exp-outline__row"><a class="exp-outline__link" href={$node.url_alias|ezurl}>{'All %count pages on the page itself'|i18n( 'design/standard/outline', '', hash( '%count', $o_count ) )}</a></div></li>
{/if}
{undef $o_limit $o_max_depth $o_filter $o_count_filter $o_children $o_count}
