{* Setup > Custom tags (customtag/catalog): every library tag by family, with a search, a state filter and its state
   for one scope; switching a tag on or off and the site-wide choices.

   Variables: rows (name, label, description, family, since, default_set, on, trusted, interactive, consent, inline,
   attributes, aliases, outputs, used), count, total, on_count, limit, families (family => count), family, search,
   state, states, scopes (key => label), scope, settings (mode, enabled, disabled, class_attributes, role_policy),
   modes, scanned_at, view_parameters, page_uri, messages.

   The same file is in design/admin and design/admin4. Guide: doc/eng-us/features/6.0/custom-tag-admin.md *}
{def $scope_part=concat( '/(scope)/', $scope )
     $here=concat( 'customtag/catalog', $scope_part, cond( $family, concat( '/(family)/', $family ), '' ), cond( $search, concat( '/(search)/', $search|view_parameter ), '' ), cond( ne( $state, 'all' ), concat( '/(state)/', $state ), '' ), cond( $view_parameters.offset, concat( '/(offset)/', $view_parameters.offset ), '' ) )}
<div class="a4-page a4-setup-customtag" id="exp-customtag-catalog">

<div class="a4-pagehead">
    <div class="a4-pagehead-main">
        <h1 class="a4-pagehead-title context-title">{'Custom tags'|i18n( 'design/admin/customtag' )}</h1>
        <p class="a4-pagehead-sub">{'The library of custom tags editors insert into rich text. Switch a tag on or off for a siteaccess, a class attribute or a role; stored content always renders and stays editable.'|i18n( 'design/admin/customtag' )}</p>
    </div>
    <div class="a4-pagehead-actions">
        <a class="a4-btn" href={'customtag/usage'|ezurl}><span class="a4-icon a4-bi-bar-chart-line" aria-hidden="true"></span>{'Usage'|i18n( 'design/admin/customtag' )}</a>
        <a class="a4-btn" href={concat( 'customtag/presets', $scope_part )|ezurl}><span class="a4-icon a4-bi-sliders" aria-hidden="true"></span>{'Presets'|i18n( 'design/admin/customtag' )}</a>
    </div>
</div>

{include uri='design:customtag/messages.tpl' messages=$messages}

<form method="post" action={'customtag/catalog'|ezurl} class="a4-filterbar" role="search">
    <div class="a4-field">
        <label class="a4-label" for="customtag-scope">{'Settings of'|i18n( 'design/admin/customtag' )}</label>
        <select class="a4-input" id="customtag-scope" name="Scope">
            {foreach $scopes as $key => $label}<option value="{$key|wash}"{if eq( $key, $scope )} selected="selected"{/if}>{if eq( $key, 'global' )}{'Every siteaccess (settings/override)'|i18n( 'design/admin/customtag' )}{else}{$label|wash}{/if}</option>{/foreach}
        </select>
    </div>
    <div class="a4-field">
        <label class="a4-label" for="customtag-search">{'Search'|i18n( 'design/admin/customtag' )}</label>
        <input class="a4-input" type="search" id="customtag-search" name="Search" value="{$search|wash}" maxlength="80" />
    </div>
    <div class="a4-field">
        <label class="a4-label" for="customtag-state">{'State'|i18n( 'design/admin/customtag' )}</label>
        <select class="a4-input" id="customtag-state" name="State">
            {foreach $states as $s}<option value="{$s|wash}"{if eq( $s, $state )} selected="selected"{/if}>{include uri='design:customtag/state_text.tpl' state=$s}</option>{/foreach}
        </select>
    </div>
    <input type="hidden" name="Family" value="{$family|wash}" />
    <div class="a4-field">
        <span class="a4-label">&nbsp;</span>
        <button type="submit" class="a4-btn"><span class="a4-icon a4-bi-search" aria-hidden="true"></span>{'Filter'|i18n( 'design/admin/customtag' )}</button>
    </div>
</form>

<nav class="a4-tabs a4-section" aria-label="{'Families'|i18n( 'design/admin/customtag' )|wash}">
    {if eq( $family, '' )}<span class="current" aria-current="page">{'All (%count)'|i18n( 'design/admin/customtag',, hash( '%count', $total ) )}</span>{else}<a href={concat( 'customtag/catalog', $scope_part )|ezurl}>{'All (%count)'|i18n( 'design/admin/customtag',, hash( '%count', $total ) )}</a>{/if}
    {foreach $families as $name => $n}
    {if eq( $family, $name )}<span class="current" aria-current="page">{include uri='design:customtag/family_text.tpl' family=$name} ({$n|wash})</span>{else}<a href={concat( 'customtag/catalog', $scope_part, '/(family)/', $name )|ezurl}>{include uri='design:customtag/family_text.tpl' family=$name} ({$n|wash})</a>{/if}
    {/foreach}
</nav>

<section class="a4-card is-flush a4-section" aria-labelledby="customtag-list">
    <div class="a4-card-head">
        <h2 class="a4-h3 a4-card-title" id="customtag-list">{'%count tags, %on switched on'|i18n( 'design/admin/customtag',, hash( '%count', $count, '%on', $on_count ) )}</h2>
        <p class="a4-meta">{if $scanned_at}{'Uses from the scan of %date.'|i18n( 'design/admin/customtag',, hash( '%date', $scanned_at|l10n( 'shortdatetime' ) ) )}{else}{'No usage scan yet.'|i18n( 'design/admin/customtag' )}{/if}</p>
    </div>
    {if $rows|count}
    <form method="post" action={$here|ezurl}>
    <div class="a4-table-wrap" role="region" aria-labelledby="customtag-list" tabindex="0">
    <table class="a4-table">
        <thead><tr>
            <th scope="col">{'Tag'|i18n( 'design/admin/customtag' )}</th>
            <th scope="col">{'Family'|i18n( 'design/admin/customtag' )}</th>
            <th scope="col">{'Kind'|i18n( 'design/admin/customtag' )}</th>
            <th scope="col" class="a4-num">{'Uses'|i18n( 'design/admin/customtag' )}</th>
            <th scope="col">{'State'|i18n( 'design/admin/customtag' )}</th>
            <th scope="col"><span class="a4-sr-only">{'Switch'|i18n( 'design/admin/customtag' )}</span></th>
        </tr></thead>
        <tbody>
        {foreach $rows as $row}
        <tr>
            <td><a href={concat( 'customtag/tag/', $row.name, $scope_part )|ezurl}><strong>{$row.label|wash}</strong></a> <code class="a4-code">{$row.name|wash}</code>
                {if $row.description}<div class="a4-meta">{$row.description|wash}</div>{/if}
                {if $row.aliases|count}<div class="a4-meta">{'Also stored as %aliases'|i18n( 'design/admin/customtag',, hash( '%aliases', $row.aliases|implode( ', ' ) ) )|wash}</div>{/if}</td>
            <td>{include uri='design:customtag/family_text.tpl' family=$row.family}</td>
            <td><span class="a4-badges">
                <span class="a4-badge is-mono">{if $row.inline}{'inline'|i18n( 'design/admin/customtag' )}{else}{'block'|i18n( 'design/admin/customtag' )}{/if}</span>
                {if $row.default_set}<span class="a4-badge is-info">{'default set'|i18n( 'design/admin/customtag' )}</span>{/if}
                {if $row.trusted}<span class="a4-badge is-warn">{'trusted'|i18n( 'design/admin/customtag' )}</span>{/if}
                {if $row.consent}<span class="a4-badge">{'consent'|i18n( 'design/admin/customtag' )}</span>{/if}
                {if $row.interactive}<span class="a4-badge">{'script'|i18n( 'design/admin/customtag' )}</span>{/if}
            </span></td>
            <td class="a4-num">{$row.used|wash}</td>
            <td>{if $row.on}<span class="a4-tag is-ok">{'On'|i18n( 'design/admin/customtag' )}</span>{else}<span class="a4-tag is-mono">{'Off'|i18n( 'design/admin/customtag' )}</span>{/if}</td>
            <td class="a4-end">{if $row.on}<button type="submit" class="a4-btn a4-btn-small" name="SwitchButton" value="{$row.name|wash}:off"><span class="a4-icon a4-bi-toggle-off" aria-hidden="true"></span>{'Switch off'|i18n( 'design/admin/customtag' )}<span class="a4-sr-only"> {$row.label|wash}</span></button>{else}<button type="submit" class="a4-btn a4-btn-small" name="SwitchButton" value="{$row.name|wash}:on"><span class="a4-icon a4-bi-toggle-on" aria-hidden="true"></span>{'Switch on'|i18n( 'design/admin/customtag' )}<span class="a4-sr-only"> {$row.label|wash}</span></button>{/if}</td>
        </tr>
        {/foreach}
        </tbody>
    </table>
    </div>
    </form>
    {else}
    <div class="a4-card-body"><p class="a4-empty">{if or( $search, $family, ne( $state, 'all' ) )}{'No tag matches the filter.'|i18n( 'design/admin/customtag' )}{else}{'This siteaccess has no library tag.'|i18n( 'design/admin/customtag' )}{/if}</p></div>
    {/if}
    <div class="a4-card-foot">
    {include name=navigator
             uri='design:navigator/google.tpl'
             page_uri=$page_uri
             item_count=$count
             view_parameters=$view_parameters
             item_limit=$limit}
    </div>
</section>

<section class="a4-card a4-section" aria-labelledby="customtag-site">
    <div class="a4-card-head"><h2 class="a4-h3 a4-card-title" id="customtag-site">{'Choices for the site'|i18n( 'design/admin/customtag' )}</h2></div>
    <form method="post" action={$here|ezurl} class="a4-card-body a4-form a4-stack">
        <fieldset class="a4-field">
            <legend class="a4-label">{'Library tags offered to editors'|i18n( 'design/admin/customtag' )}</legend>
            <div class="a4-radios">
            {foreach $modes as $mode}
                <label class="a4-check"><input type="radio" name="LibraryTagSet" value="{$mode|wash}"{if eq( $mode, $settings.mode )} checked="checked"{/if} />
                {if eq( $mode, 'default' )}{'The curated default set, with the tags switched on and off here'|i18n( 'design/admin/customtag' )}{elseif eq( $mode, 'all' )}{'Every library tag, but the tags switched off here'|i18n( 'design/admin/customtag' )}{else}{'No library tag'|i18n( 'design/admin/customtag' )}{/if}</label>
            {/foreach}
            </div>
        </fieldset>
        <label class="a4-check"><input type="checkbox" name="LibraryRolePolicy" value="1"{if $settings.role_policy} checked="checked"{/if} /> {'Offer editors only the tags their roles grant (customtag/use)'|i18n( 'design/admin/customtag' )}</label>
        <p class="a4-help">{'Saved in content.ini of the chosen settings. You are asked to verify it is you before anything is written.'|i18n( 'design/admin/customtag' )}</p>
        <div class="a4-actions"><button type="submit" class="a4-btn a4-btn-primary" name="SaveSiteButton" value="1"><span class="a4-icon a4-bi-floppy" aria-hidden="true"></span>{'Save'|i18n( 'design/admin/customtag' )}</button></div>
    </form>
</section>

</div>
{undef $scope_part $here}
