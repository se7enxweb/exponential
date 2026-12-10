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
    What an item of the tree opens into: this page's own outline, then the pages under it (each opens the same
    way, down to layout.ini [outline] MaxSubtreeDepth page levels) *}{if $o_node}{cache-block keys=array( 'outline-node', $o_node.node_id, $o_depth, $o_user_key, $access_type.name ) subtree_expiry=$o_node.node_id}
<ul class="exp-outline__group">
{$module_result.content|page_outline_tree( hash( 'url', $o_node.url_alias|ezurl( 'no', 'full' ) ) )}
{if and( ezini( 'outline', 'Subtree', 'layout.ini' )|eq( 'enabled' ), $o_node.children_count|gt( 0 ) )}
<li class="exp-outline__item exp-outline__item--section"><details class="exp-outline__details"><summary class="exp-outline__row"><span class="exp-outline__text">{'Pages under this page'|i18n( 'design/standard/outline' )}</span></summary><ul class="exp-outline__group">
{include uri='design:outline/children.tpl' node=$o_node depth=$o_depth}
</ul></details></li>
{/if}
</ul>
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
    <title>{'Outline'|i18n( 'design/standard/outline' )}: {$o_title|wash} - {$site.title|wash}</title>
    <meta name="robots" content="noindex, follow">
    <link rel="canonical" href={$o_page|ezurl( 'double', 'full' )}>
    <link rel="alternate" type="text/x-opml" title="{'Outline (OPML)'|i18n( 'design/standard/outline' )}" href={concat( '/layout/set/opml/', $o_page_path )|ezurl( 'double', 'full' )}>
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
    <nav class="exp-outline-tools" aria-label="{'Outline'|i18n( 'design/standard/outline' )}">
        <a href={$o_page|ezurl}>{'The page'|i18n( 'design/standard/outline' )}</a>
        <a href={concat( '/layout/set/opml/', $o_page_path )|ezurl} type="text/x-opml">{'OPML'|i18n( 'design/standard/outline' )}</a>
        <button type="button" class="exp-outline-button" data-exp-outline-action="expand" hidden>{'Expand all'|i18n( 'design/standard/outline' )}</button>
        <button type="button" class="exp-outline-button" data-exp-outline-action="collapse" hidden>{'Collapse all'|i18n( 'design/standard/outline' )}</button>
    </nav>
</header>
<main>
{cache-block keys=array( 'outline', $module_result.uri, $requested_uri_string, $o_user_key, $access_type.name )}
<ul class="exp-outline" aria-label="{'Outline'|i18n( 'design/standard/outline' )}: {$o_title|wash}" data-exp-outline-key="{$requested_uri_string|wash}" data-exp-outline-expand="{'Expand'|i18n( 'design/standard/outline' )}" data-exp-outline-collapse="{'Collapse'|i18n( 'design/standard/outline' )}" data-exp-outline-empty="{'Nothing more on this page'|i18n( 'design/standard/outline' )}">
{$module_result.content|page_outline_tree( hash( 'url', $o_page|ezurl( 'no', 'full' ) ) )}
{if and( $o_node, ezini( 'outline', 'Subtree', 'layout.ini' )|eq( 'enabled' ), $o_node.children_count|gt( 0 ) )}
<li class="exp-outline__item exp-outline__item--section"><details class="exp-outline__details"><summary class="exp-outline__row"><span class="exp-outline__text">{'Pages under this page'|i18n( 'design/standard/outline' )}</span></summary><ul class="exp-outline__group">
{include uri='design:outline/children.tpl' node=$o_node depth=1}
</ul></details></li>
{/if}
</ul>
{/cache-block}
</main>
</div>
</body>
</html>
{undef $o_title $o_page $o_page_path}{/if}
{undef $o_node $o_params $o_depth $o_user_key}
