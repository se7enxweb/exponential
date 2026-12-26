{* The presets of Setup > Custom tags (customtag/presets): named attribute values of a library tag, one section
   [CustomTagPreset_<id>] of content.ini each.

   Variables: presets (id, tag, tag_label, label, description, values, value_text, problems), tags (name, label), tag
   (the tag the list is limited to, '' for every tag), form (id, tag, label, description, values), errors, scopes,
   scope, messages.

   The same file is in design/admin and design/admin4. Guide: doc/eng-us/features/6.0/custom-tag-admin.md *}
{def $here=concat( 'customtag/presets/(scope)/', $scope, cond( $tag, concat( '/(tag)/', $tag ), '' ) )}
<div class="a4-page a4-setup-customtag" id="exp-customtag-presets">

<div class="a4-pagehead">
    <div class="a4-pagehead-main">
        <p class="a4-pagehead-pre"><a href={concat( 'customtag/catalog/(scope)/', $scope )|ezurl}>{'Custom tags'|i18n( 'design/admin/customtag' )}</a></p>
        <h1 class="a4-pagehead-title context-title">{'Presets'|i18n( 'design/admin/customtag' )}</h1>
        <p class="a4-pagehead-sub">{'A preset is a named set of attribute values of one tag, such as a warning callout. Editors find it next to the tag; the stored text keeps the tag and its values, so removing a preset changes no text.'|i18n( 'design/admin/customtag' )}</p>
    </div>
</div>

{include uri='design:customtag/messages.tpl' messages=$messages}

<form method="post" action={$here|ezurl} class="a4-filterbar">
    <div class="a4-field">
        <label class="a4-label" for="customtag-presets-scope">{'Settings of'|i18n( 'design/admin/customtag' )}</label>
        <select class="a4-input" id="customtag-presets-scope" name="Scope">
            {foreach $scopes as $key => $label}<option value="{$key|wash}"{if eq( $key, $scope )} selected="selected"{/if}>{if eq( $key, 'global' )}{'Every siteaccess (settings/override)'|i18n( 'design/admin/customtag' )}{else}{$label|wash}{/if}</option>{/foreach}
        </select>
    </div>
    <div class="a4-field"><span class="a4-label">&nbsp;</span><button type="submit" class="a4-btn">{'Show'|i18n( 'design/admin/customtag' )}</button></div>
</form>

<section class="a4-card is-flush a4-section" aria-labelledby="customtag-presets-list">
    <div class="a4-card-head"><h2 class="a4-h3 a4-card-title" id="customtag-presets-list">{'Presets (%count)'|i18n( 'design/admin/customtag',, hash( '%count', $presets|count ) )}</h2>
        {if $tag}<p class="a4-meta">{'Only the tag %tag.'|i18n( 'design/admin/customtag',, hash( '%tag', $tag ) )|wash} <a href={concat( 'customtag/presets/(scope)/', $scope )|ezurl}>{'All'|i18n( 'design/admin/customtag' )}</a></p>{/if}</div>
    {if $presets|count}
    <form method="post" action={$here|ezurl}>
    <div class="a4-table-wrap" role="region" aria-labelledby="customtag-presets-list" tabindex="0">
    <table class="a4-table">
        <thead><tr>
            <th scope="col">{'Preset'|i18n( 'design/admin/customtag' )}</th>
            <th scope="col">{'Tag'|i18n( 'design/admin/customtag' )}</th>
            <th scope="col">{'Values'|i18n( 'design/admin/customtag' )}</th>
            <th scope="col"><span class="a4-sr-only">{'Remove'|i18n( 'design/admin/customtag' )}</span></th>
        </tr></thead>
        <tbody>
        {foreach $presets as $p}
        <tr>
            <td><strong>{$p.label|wash}</strong> <code class="a4-code">{$p.id|wash}</code>{if $p.description}<div class="a4-meta">{$p.description|wash}</div>{/if}
                {foreach $p.problems as $problem}<div class="a4-bad-text">{$problem|wash}</div>{/foreach}</td>
            <td><a href={concat( 'customtag/tag/', $p.tag, '/(scope)/', $scope )|ezurl}>{$p.tag_label|wash}</a></td>
            <td><code class="a4-code">{$p.value_text|wash}</code></td>
            <td class="a4-end"><button type="submit" class="a4-btn a4-btn-small a4-btn-outline-danger" name="RemoveButton" value="{$p.id|wash}"><span class="a4-icon a4-bi-trash" aria-hidden="true"></span>{'Remove'|i18n( 'design/admin/customtag' )}<span class="a4-sr-only"> {$p.label|wash}</span></button></td>
        </tr>
        {/foreach}
        </tbody>
    </table>
    </div>
    </form>
    {else}
    <div class="a4-card-body"><p class="a4-empty">{'No preset yet.'|i18n( 'design/admin/customtag' )}</p></div>
    {/if}
</section>

<section class="a4-card a4-section" aria-labelledby="customtag-presets-add">
    <div class="a4-card-head"><h2 class="a4-h3 a4-card-title" id="customtag-presets-add">{'Add or replace a preset'|i18n( 'design/admin/customtag' )}</h2></div>
    <form method="post" action={$here|ezurl} class="a4-card-body a4-form a4-stack">
        {if $errors|count}<div class="a4-error-summary" role="alert"><ul>{foreach $errors as $e}<li>{$e|wash}</li>{/foreach}</ul></div>{/if}
        <div class="a4-grid">
            <div class="a4-field">
                <label class="a4-label" for="customtag-preset-id">{'Id'|i18n( 'design/admin/customtag' )}</label>
                <input class="a4-input" type="text" id="customtag-preset-id" name="PresetId" value="{$form.id|wash}" maxlength="64" pattern="[a-z][a-z0-9_]{ldelim}1,63{rdelim}" required="required" />
                <div class="a4-help">{'Lowercase letters, digits and underscores; an existing id is replaced.'|i18n( 'design/admin/customtag' )}</div>
            </div>
            <div class="a4-field">
                <label class="a4-label" for="customtag-preset-tag">{'Tag'|i18n( 'design/admin/customtag' )}</label>
                <select class="a4-input" id="customtag-preset-tag" name="PresetTag">{foreach $tags as $t}<option value="{$t.name|wash}"{if eq( $t.name, $form.tag )} selected="selected"{/if}>{$t.label|wash} ({$t.name|wash})</option>{/foreach}</select>
            </div>
            <div class="a4-field">
                <label class="a4-label" for="customtag-preset-label">{'Label'|i18n( 'design/admin/customtag' )}</label>
                <input class="a4-input" type="text" id="customtag-preset-label" name="PresetLabel" value="{$form.label|wash}" maxlength="200" required="required" />
            </div>
            <div class="a4-field">
                <label class="a4-label" for="customtag-preset-description">{'Description'|i18n( 'design/admin/customtag' )}</label>
                <input class="a4-input" type="text" id="customtag-preset-description" name="PresetDescription" value="{$form.description|wash}" maxlength="200" />
            </div>
            <div class="a4-field a4-field-wide">
                <label class="a4-label" for="customtag-preset-values">{'Attribute values'|i18n( 'design/admin/customtag' )}</label>
                <textarea class="a4-input" id="customtag-preset-values" name="PresetValues" rows="4">{$form.values|wash}</textarea>
                <div class="a4-help">{'One name=value per line, for example variant=warning. Each value is checked against its attribute.'|i18n( 'design/admin/customtag' )}</div>
            </div>
        </div>
        <p class="a4-help">{'Saved in content.ini of the chosen settings. You are asked to verify it is you before anything is written.'|i18n( 'design/admin/customtag' )}</p>
        <div class="a4-actions"><button type="submit" class="a4-btn a4-btn-primary" name="SaveButton" value="1"><span class="a4-icon a4-bi-floppy" aria-hidden="true"></span>{'Save the preset'|i18n( 'design/admin/customtag' )}</button></div>
    </form>
</section>

</div>
{undef $here}
