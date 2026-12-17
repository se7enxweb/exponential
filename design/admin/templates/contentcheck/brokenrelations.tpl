{* The contentcheck/brokenrelations view (doc/eng-us/features/6.0/content-checks.md, "Broken relations"). Read only.

   Variables: result (node, excluded, findings, checked, last, done, error), params (node_id, exclude, kinds,
   relations, after, limit), scope (the start location, see scope.tpl), kinds, relations, page_uri, filter_suffix, limit, limit_choices, limit_preference.
   The sources are walked by object id: a page shows the findings of the objects checked for it, and "Next page"
   goes on after the last of them (After). A target the user may not read is "unavailable",
   without id or state. missing_files: the target "Missing files" (enabled, only, storage_dir and, when ticked, the
   section of expContentCheckFiles::section(), drawn by contentcheck/missingfiles.tpl). The same file is in
   design/admin and design/admin4. *}
{def $kind_names = hash( 'deleted', 'Deleted'|i18n( 'kernel/contentcheck' ),
                         'trash', 'In the trash'|i18n( 'kernel/contentcheck' ),
                         'hidden', 'Hidden'|i18n( 'kernel/contentcheck' ),
                         'unpublished', 'Never published'|i18n( 'kernel/contentcheck' ),
                         'no_location', 'Without location'|i18n( 'kernel/contentcheck' ),
                         'unavailable', 'Not available to you'|i18n( 'kernel/contentcheck' ) )
     $kind_classes = hash( 'deleted', 'is-bad', 'trash', 'is-bad', 'hidden', 'is-warn', 'unpublished', 'is-warn', 'no_location', 'is-warn', 'unavailable', 'is-info' )
     $relation_names = hash( 'xml', 'Links and embeds in rich text'|i18n( 'kernel/contentcheck' ),
                             'object', 'Object relations and relation fields'|i18n( 'kernel/contentcheck' ) )
     $via_names = hash( 'link', 'Link'|i18n( 'kernel/contentcheck' ),
                        'embed', 'Embed'|i18n( 'kernel/contentcheck' ),
                        'embed-inline', 'Inline embed'|i18n( 'kernel/contentcheck' ),
                        'relation', 'Object relation'|i18n( 'kernel/contentcheck' ),
                        'attribute', 'Relation field'|i18n( 'kernel/contentcheck' ) )
     $hint_names = hash( 'remove', 'Remove the reference from the field, or choose another target.'|i18n( 'kernel/contentcheck' ),
                         'restore', 'Restore the target from the trash, or remove the reference.'|i18n( 'kernel/contentcheck' ),
                         'reveal', 'Reveal the target, or remove the reference.'|i18n( 'kernel/contentcheck' ),
                         'publish', 'Publish the target, or remove the reference.'|i18n( 'kernel/contentcheck' ),
                         'locate', 'Give the target a location, or remove the reference.'|i18n( 'kernel/contentcheck' ),
                         'ask', 'Ask someone who may read the target to check it.'|i18n( 'kernel/contentcheck' ) )
     $where_names = hash( 'item', 'Collection item'|i18n( 'kernel/contentcheck' ),
                          'query', 'Dynamic collection'|i18n( 'kernel/contentcheck' ),
                          'parameter', 'Block parameter'|i18n( 'kernel/contentcheck' ),
                          'rule', 'Rule target'|i18n( 'kernel/contentcheck' ) )
     $node = $result.node
     $findings = $result.findings}

<div class="context-block a4-page a4-contentcheck">

<div class="box-header"><div class="box-ml">
<h1 class="context-title">{'Broken relations'|i18n( 'kernel/contentcheck' )}</h1>
</div></div>

<div class="box-bc"><div class="box-ml"><div class="box-content">

<p class="a4-intro">{'Visible, published content that refers to something a visitor cannot reach: an object or node that was deleted, is in the trash, is hidden or was never published. Checked are the object relations and relation fields of the published version (also their data, where no relation was recorded) and the links and embeds in its rich text, and on the first page the blocks, collections and rules of the layouts. Each finding says what to do. Nothing is changed here; open a source to edit it.'|i18n( 'kernel/contentcheck' )}</p>

{if eq( $result.error, 'database' )}
<div class="a4-notice is-warn" role="alert">{'This check is not available on this database.'|i18n( 'kernel/contentcheck' )}</div>
{/if}

<section aria-labelledby="cc-filter-title">
<h2 class="a4-sr-only" id="cc-filter-title">{'Filter'|i18n( 'kernel/contentcheck' )}</h2>
<form class="a4-filterbar" method="post" action={$page_uri|ezurl}>
    {include uri='design:contentcheck/scope.tpl' scope=$scope}
    <div class="a4-field">
        <label for="cc-exclude">{'Leave out the nodes below'|i18n( 'kernel/contentcheck' )}</label>
        <input type="text" id="cc-exclude" name="Exclude" value="{$params.exclude|implode( ', ' )|wash}" maxlength="250" spellcheck="false" aria-describedby="cc-exclude-help" />
        <span class="a4-help" id="cc-exclude-help">{'Node ids, separated by commas.'|i18n( 'kernel/contentcheck' )}{if $result.excluded|count|gt( 0 )} {'Left out: %count subtrees.'|i18n( 'kernel/contentcheck',, hash( '%count', $result.excluded|count ) )}{/if}</span>
    </div>
    <fieldset class="a4-field">
        <legend>{'Targets'|i18n( 'kernel/contentcheck' )}</legend>
        <div class="a4-chips">
        {foreach $kinds as $kind}
            <label class="a4-chip"><input type="checkbox" name="Kind[]" value="{$kind|wash}"{if $kinds_shown|contains( $kind )} checked="checked"{/if} /><span>{$kind_names[$kind]|wash}</span></label>
        {/foreach}
        {if $missing_files.storage_dir|ne( '' )}<label class="a4-chip"><input type="checkbox" name="Kind[]" value="missing_file"{if $missing_files.enabled} checked="checked"{/if} /><span>{'Missing files in %dir'|i18n( 'kernel/contentcheck',, hash( '%dir', $missing_files.storage_dir ) )|wash}</span></label>{/if}
        </div>
    </fieldset>
    <fieldset class="a4-field">
        <legend>{'References'|i18n( 'kernel/contentcheck' )}</legend>
        <div class="a4-chips">
        {foreach $relations as $relation}
            <label class="a4-chip"><input type="checkbox" name="Relation[]" value="{$relation|wash}"{if $relations_shown|contains( $relation )} checked="checked"{/if} /><span>{$relation_names[$relation]|wash}</span></label>
        {/foreach}
        </div>
    </fieldset>
    {if $missing_files.enabled}{include uri='design:contentcheck/missingfiles_filter.tpl' files=$missing_files part='chips'}{/if}
    <div class="a4-field">
        <button type="submit" class="a4-btn a4-btn-primary"><span class="a4-icon a4-bi-box-arrow-in-right" aria-hidden="true"></span>{'Show'|i18n( 'kernel/contentcheck' )}</button>
    </div>
    {include uri='design:contentcheck/filter_choice.tpl' group='Kind' label='Targets'|i18n( 'kernel/contentcheck' )}
    {include uri='design:contentcheck/filter_choice.tpl' group='Relation' label='References'|i18n( 'kernel/contentcheck' )}
    {if $missing_files.enabled}{include uri='design:contentcheck/missingfiles_filter.tpl' files=$missing_files part='choice'}{/if}
</form>
</section>

{if $missing_files.only|not}
<section class="a4-section" aria-labelledby="cc-list-title">
{include uri='design:contentcheck/results_head.tpl' title='Findings'|i18n( 'kernel/contentcheck' ) title_id='cc-list-title'
         offset=0 limit=$limit count=-1
         count_text=cond( $params.after|gt( 0 ), '%count objects checked after object %after.'|i18n( 'kernel/contentcheck',, hash( '%count', $result.checked, '%after', $params.after ) ), '%count objects checked.'|i18n( 'kernel/contentcheck',, hash( '%count', $result.checked ) ) )}

{if $findings|count|eq( 0 )}
<p class="a4-empty">{if $result.done}{'No broken relation found.'|i18n( 'kernel/contentcheck' )}{else}{'No broken relation found among these objects. Go on with the next page.'|i18n( 'kernel/contentcheck' )}{/if}</p>
{else}
<div class="a4-table-wrap">
<table class="a4-table">
<thead>
<tr>
    <th scope="col">{'Source'|i18n( 'kernel/contentcheck' )}</th>
    <th scope="col">{'Field'|i18n( 'kernel/contentcheck' )}</th>
    <th scope="col">{'Target'|i18n( 'kernel/contentcheck' )}</th>
    <th scope="col">{'State'|i18n( 'kernel/contentcheck' )}</th>
    <th scope="col"><span class="a4-sr-only">{'Actions'|i18n( 'kernel/contentcheck' )}</span></th>
</tr>
</thead>
<tbody>
{foreach $findings as $finding}
<tr>
    <td><a href={concat( '/content/view/full/', $finding.source_node_id )|ezurl}>{$finding.source_name|wash}</a>
        <div class="a4-meta">{$finding.class_name|wash} &middot; {'Object %id'|i18n( 'kernel/contentcheck',, hash( '%id', $finding.source_id ) )}</div></td>
    <td>{if $finding.field_name|ne( '' )}{$finding.field_name|wash}{else}&ndash;{/if}{if $finding.language|ne( '' )} <span class="a4-tag is-mono">{$finding.language|wash}</span>{/if}
        <div class="a4-meta">{$via_names[$finding.via]|wash}</div></td>
    <td>{if eq( $finding.kind, 'unavailable' )}{'Target not available'|i18n( 'kernel/contentcheck' )}{elseif eq( $finding.target_type, 'node' )}{'Node %id'|i18n( 'kernel/contentcheck',, hash( '%id', $finding.target_id ) )}{else}{'Object %id'|i18n( 'kernel/contentcheck',, hash( '%id', $finding.target_id ) )}{/if}
        {if $finding.target_name|ne( '' )}<div class="a4-meta">{$finding.target_name|wash}</div>{/if}</td>
    <td><span class="a4-tag {$kind_classes[$finding.kind]}">{$kind_names[$finding.kind]|wash}</span>
        <div class="a4-meta">{$hint_names[$finding.hint]|wash}</div></td>
    <td>{if $finding.can_edit}<a class="a4-btn a4-btn-small" href={concat( '/content/edit/', $finding.source_id )|ezurl} title="{'Edit'|i18n( 'kernel/contentcheck' )|wash}"><span class="a4-icon a4-bi-pencil" aria-hidden="true"></span>{'Edit'|i18n( 'kernel/contentcheck' )}</a>{/if}</td>
</tr>
{/foreach}
</tbody>
</table>
</div>
{/if}

{include uri='design:contentcheck/pager.tpl' page_uri=$page_uri page_uri_suffix=$filter_suffix item_count=-1 view_parameters=hash()
         limit=$limit limit_choices=$limit_choices limit_preference=$limit_preference
         size_title='Show %count findings per page.'|i18n( 'kernel/contentcheck' )
         start_url=cond( $params.after|gt( 0 ), concat( $page_uri, $filter_suffix ), '' )
         next_url=cond( $result.done, '', concat( $page_uri, $filter_suffix, '/(after)/', $result.last ) )}
</section>
{/if}

{if $missing_files.enabled}{include uri='design:contentcheck/missingfiles.tpl' files=$missing_files page_uri=$page_uri filter_suffix=$filter_suffix}{/if}

{if $result.layouts|count|gt( 0 )}
<section class="a4-section" aria-labelledby="cc-layouts-title">
<div class="a4-section-head">
    <h2 class="a4-h2" id="cc-layouts-title">{'Layouts (%count)'|i18n( 'kernel/contentcheck',, hash( '%count', $result.layouts|count ) )}</h2>
    <span class="a4-meta">{'Blocks, collections and rules of every layout that name content a visitor cannot reach. Fix them in the layout editor.'|i18n( 'kernel/contentcheck' )}</span>
</div>
<div class="a4-table-wrap">
<table class="a4-table">
<thead>
<tr>
    <th scope="col">{'Layout'|i18n( 'kernel/contentcheck' )}</th>
    <th scope="col">{'Where'|i18n( 'kernel/contentcheck' )}</th>
    <th scope="col">{'Target'|i18n( 'kernel/contentcheck' )}</th>
    <th scope="col">{'State'|i18n( 'kernel/contentcheck' )}</th>
</tr>
</thead>
<tbody>
{foreach $result.layouts as $finding}
<tr>
    <td>{if $finding.layout_name|ne( '' )}{$finding.layout_name|wash}{else}&ndash;{/if}
        <div class="a4-meta">{'Layout %id'|i18n( 'kernel/contentcheck',, hash( '%id', $finding.layout_id ) )}</div></td>
    <td>{$where_names[$finding.where]|wash}
        <div class="a4-meta">{if $finding.block_id|gt( 0 )}{'Block %id'|i18n( 'kernel/contentcheck',, hash( '%id', $finding.block_id ) )}{else}{'Rule %id'|i18n( 'kernel/contentcheck',, hash( '%id', $finding.rule_id ) )}{/if} &middot; {$finding.detail|wash}</div></td>
    <td>{if eq( $finding.target_type, 'object' )}{'Object %id'|i18n( 'kernel/contentcheck',, hash( '%id', $finding.target_id ) )}{elseif eq( $finding.target_type, 'remote' )}{'Remote id %id'|i18n( 'kernel/contentcheck',, hash( '%id', $finding.target_id ) )|wash}{else}{'Node %id'|i18n( 'kernel/contentcheck',, hash( '%id', $finding.target_id ) )}{/if}</td>
    <td><span class="a4-tag {$kind_classes[$finding.kind]}">{$kind_names[$finding.kind]|wash}</span>
        <div class="a4-meta">{if eq( $finding.where, 'rule' )}{'Change or remove the rule target.'|i18n( 'kernel/contentcheck' )}{else}{$hint_names[$finding.hint]|wash}{/if}</div></td>
</tr>
{/foreach}
</tbody>
</table>
</div>
</section>
{/if}

</div></div></div>
</div>
{undef $kind_names $kind_classes $relation_names $via_names $hint_names $where_names $node $findings}
