{* The outline browser, /layout/set/outline/<path> (settings/layout.ini [outline]): the page's rendered content as an
   outline that opens and closes (operator page_outline_tree, the same outline as /layout/set/opml/<path>), then the
   pages under it, whose own pages load when they open. /(fragment)/children answers only those pages (list items),
   for javascript/exp-outline.js. Without JavaScript every item is a <details>.
   Guide: doc/eng-us/features/6.0/outline-browser.md. Override it in a design extension like any pagelayout. *}
{def $o_node = cond( and( is_set( $module_result.node_id ), $module_result.node_id ), fetch( 'content', 'node', hash( 'node_id', $module_result.node_id ) ), false() )
     $o_params = cond( is_set( $module_result.view_parameters ), $module_result.view_parameters, hash() )
     $o_depth = cond( and( is_set( $o_params.depth ), $o_params.depth|int|gt( 0 ) ), $o_params.depth|int, 1 )
     $o_user_key = concat( $current_user.role_id_list|implode( ',' ), ';', $current_user.limited_assignment_value_list|implode( ',' ) )}
{if and( is_set( $o_params.fragment ), $o_params.fragment|eq( 'children' ) )}{*
    What an item of the tree opens into (a page under the page, a card or link to a node): the node's content by
    attribute category (Content, Meta ...), its page when it has a layout of its own (its blocks are no attributes),
    then the pages under it; each opens the same way, down to layout.ini [outline] MaxSubtreeDepth page levels *}{if $o_node}{cache-block keys=array( 'outline-node', $o_node.node_id, $o_depth, $o_user_key, $access_type.name, $o_node.object.current_language ) subtree_expiry=$o_node.node_id}
{def $o_has_layout = fetch( 'layout', 'page_layout', hash( 'node_id', $o_node.node_id, 'view_mode', 'full', 'layout_set', 'outline', 'values', false() ) )
     $o_sub = ''}
<ul class="exp-outline__group">
{''|page_outline_tree( hash( 'url', $o_node.url_alias|ezurl( 'no', 'full' ), 'node_id', $o_node.node_id, 'node_only', true() ) )}
{if $o_has_layout}{set-block variable=$o_body}{include uri='design:layout_set/page_body.tpl' module_result=$module_result layout_set='outline'}{/set-block}
{$o_body|page_outline_tree( hash( 'url', $o_node.url_alias|ezurl( 'no', 'full' ), 'node_id', $o_node.node_id, 'page_only', true() ) )}{/if}
{if and( ezini( 'outline', 'Subtree', 'layout.ini' )|eq( 'enabled' ), $o_node.children_count|gt( 0 ) )}{set-block variable=$o_sub}{include uri='design:outline/children.tpl' node=$o_node depth=$o_depth}{/set-block}{/if}
{if $o_sub|trim|ne( '' )}
<li class="exp-outline__item exp-outline__item--section"><details class="exp-outline__details"><summary class="exp-outline__row"><span class="exp-outline__text">{'Sub items'|i18n( 'design/admin/content/edit' )}</span></summary><ul class="exp-outline__group">
{$o_sub}
</ul></details></li>
{/if}
</ul>
{undef $o_has_layout $o_sub}
{/cache-block}{/if}{else}{*
*}{def $o_title = cond( $o_node, $o_node.name, '' )
       $o_page = concat( '/', $requested_uri_string|trim( '/' ) )
       $o_page_path = $requested_uri_string|trim( '/' )}
{if and( $o_title|eq( '' ), is_set( $module_result.path ), $module_result.path|count )}{def $o_last = $module_result.path|extract_right( 1 )}{set $o_title = $o_last.0.text}{undef $o_last}{/if}
{if $o_title|eq( '' )}{set $o_title = $site.title}{/if}
<!DOCTYPE html>
<html lang="{$site.http_equiv.Content-language|wash}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{'Content structure'|i18n( 'design/admin/pagelayout' )}: {$o_title|wash} - {$site.title|wash}</title>
    <meta name="robots" content="noindex, follow">
    <link rel="canonical" href={$o_page|ezurl( 'double', 'full' )}>
    <link rel="alternate" type="text/x-opml" title="OPML" href={concat( '/layout/set/opml/', $o_page_path )|ezurl( 'double', 'full' )}>
    <link rel="stylesheet" href={'stylesheets/exp-outline.css'|ezdesign}>
    {foreach ezini( 'outline', 'StylesheetList', 'layout.ini' ) as $o_css}<link rel="stylesheet" href={concat( 'stylesheets/', $o_css )|ezdesign}>
    {/foreach}
    {foreach ezini( 'outline', 'HeadScriptList', 'layout.ini' ) as $o_js}<script src={concat( 'javascript/', $o_js )|ezdesign}></script>
    {/foreach}
    <script src={'javascript/exp-outline.js'|ezdesign} defer></script>
</head>
<body class="exp-outline-page">
<div class="exp-outline-wrap">
<header>
    <p class="exp-outline-site"><a href={'/'|ezurl}>{$site.title|wash}</a></p>
    <h1 class="exp-outline-title">{$o_title|wash}</h1>
    <nav class="exp-outline-tools" aria-label="{'Content structure'|i18n( 'design/admin/pagelayout' )}">
        <a href={$o_page|ezurl}>{'Back'|i18n( 'design/admin/content/browse' )}</a>
        <a href={concat( '/layout/set/opml/', $o_page_path )|ezurl} type="text/x-opml">OPML</a>
        <button type="button" class="exp-outline-button" data-exp-outline-action="expand" hidden>{'Expand all'|i18n( 'kernel/exphelp' )}</button>
        <button type="button" class="exp-outline-button" data-exp-outline-action="collapse" hidden>{'Collapse all'|i18n( 'kernel/exphelp' )}</button>
    </nav>
</header>
<main>
{cache-block keys=array( 'outline', $module_result.uri, $requested_uri_string, $o_user_key, $access_type.name )}
<ul class="exp-outline" aria-label="{'Content structure'|i18n( 'design/admin/pagelayout' )}: {$o_title|wash}" data-exp-outline-key="{$requested_uri_string|wash}" data-exp-outline-expand="{'Show'|i18n( 'design/admin/content/pendinglist' )}" data-exp-outline-collapse="{'Hide'|i18n( 'design/admin/node/view/full' )}" data-exp-outline-empty="{'The subtree list is empty.'|i18n( 'design/admin/role/createpolicystep3' )}">
{set-block variable=$o_body}{include uri='design:layout_set/page_body.tpl' module_result=$module_result layout_set='outline'}{/set-block}
{$o_body|page_outline_tree( hash( 'url', $o_page|ezurl( 'no', 'full' ), 'node_id', cond( $o_node, $o_node.node_id, 0 ) ) )}
{def $o_sub = ''}{if and( $o_node, ezini( 'outline', 'Subtree', 'layout.ini' )|eq( 'enabled' ), $o_node.children_count|gt( 0 ) )}{set-block variable=$o_sub}{include uri='design:outline/children.tpl' node=$o_node depth=1}{/set-block}{/if}
{if $o_sub|trim|ne( '' )}
<li class="exp-outline__item exp-outline__item--section"><details class="exp-outline__details"><summary class="exp-outline__row"><span class="exp-outline__text">{'Sub items'|i18n( 'design/admin/content/edit' )}</span></summary><ul class="exp-outline__group">
{$o_sub}
</ul></details></li>
{/if}{undef $o_sub}
</ul>
{/cache-block}
</main>
</div>
</body>
</html>
{undef $o_title $o_page $o_page_path}{/if}
{undef $o_node $o_params $o_depth $o_user_key}
