{* One library tag (customtag/tag/<name>): its definition, the live preview in light and dark mode, switching it on and
   off for a scope and a class attribute, the roles that grant it, its presets and its uses.

   Variables: tag (name, label, description, family, since, default_set, inline, contains, allowed_children, trusted,
   interactive, consent, schema_type, outputs, aliases, on), attributes (name, label, type, required, default, min, max,
   options, sample), scopes, scope, settings, class_attributes (key, class, attribute, limited, allowed), roles
   (role_id, role, function, tags, grants), presets (id, label, description, values), usage (count, objects,
   object_ids) or null, objects (id, name, node_id) of the uses, scanned_at, preview_siteaccess, preview_siteaccesses, messages.

   The same file is in design/admin and design/admin4. Guide: doc/eng-us/features/6.0/custom-tag-admin.md *}
{def $scope_part=concat( '/(scope)/', $scope )
     $here=concat( 'customtag/tag/', $tag.name, $scope_part )
     $preview=concat( 'customtag/preview/', $tag.name, cond( $preview_siteaccess, concat( '/(siteaccess)/', $preview_siteaccess ), '' ) )}
<div class="a4-page a4-setup-customtag" id="exp-customtag-tag">

<div class="a4-pagehead">
    <div class="a4-pagehead-main">
        <p class="a4-pagehead-pre"><a href={concat( 'customtag/catalog', $scope_part )|ezurl}>{'Custom tags'|i18n( 'design/admin/customtag' )}</a></p>
        <h1 class="a4-pagehead-title context-title">{$tag.label|wash} <code class="a4-code">{$tag.name|wash}</code></h1>
        {if $tag.description}<p class="a4-pagehead-sub">{$tag.description|wash}</p>{/if}
    </div>
    <div class="a4-pagehead-actions">
        {if $tag.on}<span class="a4-tag is-ok">{'On'|i18n( 'design/admin/customtag' )}</span>{else}<span class="a4-tag is-mono">{'Off'|i18n( 'design/admin/customtag' )}</span>{/if}
    </div>
</div>

{include uri='design:customtag/messages.tpl' messages=$messages}

<section class="a4-card a4-section" aria-labelledby="customtag-preview">
    <div class="a4-card-head"><h2 class="a4-h3 a4-card-title" id="customtag-preview">{'Live preview'|i18n( 'design/admin/customtag' )}</h2>
        <p class="a4-meta">{'Rendered with the templates and style sheets of the siteaccess. Nothing is stored.'|i18n( 'design/admin/customtag' )}</p></div>
    <div class="a4-card-body a4-stack">
        <form method="post" action={concat( $preview, '/(theme)/light' )|ezurl} target="exp-customtag-preview-light" class="a4-form a4-grid" id="exp-customtag-preview-form"
              data-light-action={concat( $preview, '/(theme)/light' )|ezurl} data-dark-action={concat( $preview, '/(theme)/dark' )|ezurl}
              data-base={concat( 'customtag/preview/', $tag.name )|ezurl}>
            {if $preview_siteaccesses|count|gt( 1 )}
            <div class="a4-field">
                <label class="a4-label" for="customtag-preview-sa">{'Design of'|i18n( 'design/admin/customtag' )}</label>
                <select class="a4-input" id="customtag-preview-sa" name="PreviewSiteAccess" data-customtag-siteaccess="1">
                    {foreach $preview_siteaccesses as $sa}<option value="{$sa|wash}"{if eq( $sa, $preview_siteaccess )} selected="selected"{/if}>{$sa|wash}</option>{/foreach}
                </select>
            </div>
            {/if}
            {foreach $attributes as $a}
            <div class="a4-field">
                <label class="a4-label" for="customtag-attr-{$a.name|wash}">{$a.label|wash}{if $a.required} <span class="a4-required-mark" aria-hidden="true">*</span>{/if}</label>
                {if eq( $a.type, 'select' )}
                <select class="a4-input" id="customtag-attr-{$a.name|wash}" name="Attributes[{$a.name|wash}]">{foreach $a.options as $o}<option value="{$o|wash}"{if eq( $o, $a.sample )} selected="selected"{/if}>{$o|wash}</option>{/foreach}</select>
                {elseif eq( $a.type, 'boolean' )}
                <select class="a4-input" id="customtag-attr-{$a.name|wash}" name="Attributes[{$a.name|wash}]"><option value="true"{if eq( $a.sample, 'true' )} selected="selected"{/if}>{'Yes'|i18n( 'design/admin/customtag' )}</option><option value="false"{if ne( $a.sample, 'true' )} selected="selected"{/if}>{'No'|i18n( 'design/admin/customtag' )}</option></select>
                {elseif eq( $a.type, 'number' )}
                <input class="a4-input" type="number" id="customtag-attr-{$a.name|wash}" name="Attributes[{$a.name|wash}]" value="{$a.sample|wash}"{if ne( $a.min, '' )} min="{$a.min|wash}"{/if}{if ne( $a.max, '' )} max="{$a.max|wash}"{/if} />
                {elseif eq( $a.type, 'date' )}
                <input class="a4-input" type="date" id="customtag-attr-{$a.name|wash}" name="Attributes[{$a.name|wash}]" value="{$a.sample|wash}" />
                {else}
                <input class="a4-input" type="{if eq( $a.type, 'url' )}url{else}text{/if}" id="customtag-attr-{$a.name|wash}" name="Attributes[{$a.name|wash}]" value="{$a.sample|wash}" />
                {/if}
            </div>
            {/foreach}
            <div class="a4-field a4-field-wide">
                <label class="a4-label" for="customtag-preview-text">{'Text inside the tag'|i18n( 'design/admin/customtag' )}</label>
                <input class="a4-input" type="text" id="customtag-preview-text" name="Text" value="{$tag.label|wash}" maxlength="2000" />
            </div>
            <div class="a4-actions a4-field-wide"><button type="submit" class="a4-btn" data-customtag-refresh="1"><span class="a4-icon a4-bi-eye" aria-hidden="true"></span>{'Show the preview'|i18n( 'design/admin/customtag' )}</button></div>
        </form>
        <div class="a4-setup-customtag-previews">
            <figure class="a4-setup-customtag-preview">
                <figcaption class="a4-embed-caption"><span class="a4-icon a4-bi-sun" aria-hidden="true"></span>{'Light'|i18n( 'design/admin/customtag' )}</figcaption>
                <iframe class="a4-setup-customtag-frame" name="exp-customtag-preview-light" title="{'Preview in light mode'|i18n( 'design/admin/customtag' )|wash}" src={concat( $preview, '/(theme)/light' )|ezurl} loading="lazy"></iframe>
            </figure>
            <figure class="a4-setup-customtag-preview">
                <figcaption class="a4-embed-caption"><span class="a4-icon a4-bi-moon" aria-hidden="true"></span>{'Dark'|i18n( 'design/admin/customtag' )}</figcaption>
                <iframe class="a4-setup-customtag-frame" name="exp-customtag-preview-dark" title="{'Preview in dark mode'|i18n( 'design/admin/customtag' )|wash}" src={concat( $preview, '/(theme)/dark' )|ezurl} loading="lazy"></iframe>
            </figure>
        </div>
    </div>
</section>

<div class="a4-grid a4-setup-customtag-columns">
<section class="a4-card a4-section" aria-labelledby="customtag-definition">
    <div class="a4-card-head"><h2 class="a4-h3 a4-card-title" id="customtag-definition">{'Definition'|i18n( 'design/admin/customtag' )}</h2></div>
    <div class="a4-card-body">
        <dl class="a4-facts">
            <div class="a4-field-wide"><dt>{'Family'|i18n( 'design/admin/customtag' )}</dt><dd>{include uri='design:customtag/family_text.tpl' family=$tag.family}</dd></div>
            {if $tag.since}<div class="a4-field-wide"><dt>{'Since'|i18n( 'design/admin/customtag' )}</dt><dd>{$tag.since|wash}</dd></div>{/if}
            <div class="a4-field-wide"><dt>{'Placement'|i18n( 'design/admin/customtag' )}</dt><dd>{if $tag.inline}{'inline'|i18n( 'design/admin/customtag' )}{else}{'block'|i18n( 'design/admin/customtag' )}{/if}{if $tag.contains}, {'contains: %contains'|i18n( 'design/admin/customtag',, hash( '%contains', $tag.contains ) )|wash}{/if}</dd></div>
            <div class="a4-field-wide"><dt>{'Default set'|i18n( 'design/admin/customtag' )}</dt><dd>{if $tag.default_set}{'Yes'|i18n( 'design/admin/customtag' )}{else}{'No'|i18n( 'design/admin/customtag' )}{/if}</dd></div>
            <div class="a4-field-wide"><dt>{'Outputs'|i18n( 'design/admin/customtag' )}</dt><dd>{$tag.outputs|implode( ', ' )|wash}</dd></div>
            {if $tag.aliases|count}<div class="a4-field-wide"><dt>{'Also stored as'|i18n( 'design/admin/customtag' )}</dt><dd>{$tag.aliases|implode( ', ' )|wash}</dd></div>{/if}
            {if $tag.consent}<div class="a4-field-wide"><dt>{'Consent facade'|i18n( 'design/admin/customtag' )}</dt><dd>{$tag.consent|wash}</dd></div>{/if}
            {if $tag.schema_type}<div class="a4-field-wide"><dt>schema.org</dt><dd>{$tag.schema_type|wash}</dd></div>{/if}
            {if $tag.trusted}<div class="a4-field-wide"><dt>{'Trusted'|i18n( 'design/admin/customtag' )}</dt><dd>{'Writes raw HTML; storing it needs customtag/trusted.'|i18n( 'design/admin/customtag' )}</dd></div>{/if}
        </dl>
    </div>
    {if $attributes|count}
    <div class="a4-table-wrap" role="region" aria-labelledby="customtag-definition" tabindex="0">
    <table class="a4-table">
        <thead><tr><th scope="col">{'Attribute'|i18n( 'design/admin/customtag' )}</th><th scope="col">{'Type'|i18n( 'design/admin/customtag' )}</th><th scope="col">{'Default'|i18n( 'design/admin/customtag' )}</th></tr></thead>
        <tbody>
        {foreach $attributes as $a}
        <tr><td>{$a.label|wash} <code class="a4-code">{$a.name|wash}</code>{if $a.required} <span class="a4-badge is-warn">{'required'|i18n( 'design/admin/customtag' )}</span>{/if}</td>
            <td>{$a.type|wash}{if $a.options|count} <span class="a4-meta">({$a.options|implode( ', ' )|wash})</span>{/if}</td>
            <td>{$a.default|wash}</td></tr>
        {/foreach}
        </tbody>
    </table>
    </div>
    {/if}
</section>

<section class="a4-card a4-section" aria-labelledby="customtag-switch">
    <div class="a4-card-head"><h2 class="a4-h3 a4-card-title" id="customtag-switch">{'Switch on and off'|i18n( 'design/admin/customtag' )}</h2></div>
    <div class="a4-card-body a4-stack">
        <form method="post" action={$here|ezurl} class="a4-filterbar">
            <div class="a4-field">
                <label class="a4-label" for="customtag-tag-scope">{'Settings of'|i18n( 'design/admin/customtag' )}</label>
                <select class="a4-input" id="customtag-tag-scope" name="Scope">
                    {foreach $scopes as $key => $label}<option value="{$key|wash}"{if eq( $key, $scope )} selected="selected"{/if}>{if eq( $key, 'global' )}{'Every siteaccess (settings/override)'|i18n( 'design/admin/customtag' )}{else}{$label|wash}{/if}</option>{/foreach}
                </select>
            </div>
            <div class="a4-field"><span class="a4-label">&nbsp;</span><button type="submit" class="a4-btn">{'Show'|i18n( 'design/admin/customtag' )}</button></div>
        </form>
        <form method="post" action={$here|ezurl} class="a4-actions">
            {if $tag.on}
            <button type="submit" class="a4-btn" name="SwitchButton" value="off"><span class="a4-icon a4-bi-toggle-off" aria-hidden="true"></span>{'Switch off for these settings'|i18n( 'design/admin/customtag' )}</button>
            {else}
            <button type="submit" class="a4-btn a4-btn-primary" name="SwitchButton" value="on"><span class="a4-icon a4-bi-toggle-on" aria-hidden="true"></span>{'Switch on for these settings'|i18n( 'design/admin/customtag' )}</button>
            {/if}
        </form>
        {if $class_attributes|count}
        <form method="post" action={$here|ezurl} class="a4-filterbar">
            <div class="a4-field">
                <label class="a4-label" for="customtag-class-attribute">{'Class attribute'|i18n( 'design/admin/customtag' )}</label>
                <select class="a4-input" id="customtag-class-attribute" name="ClassAttribute">
                    {foreach $class_attributes as $c}<option value="{$c.key|wash}">{$c.key|wash}{if $c.limited} ({if $c.allowed}{'allowed'|i18n( 'design/admin/customtag' )}{else}{'not offered'|i18n( 'design/admin/customtag' )}{/if}){/if}</option>{/foreach}
                </select>
            </div>
            <div class="a4-field"><span class="a4-label">&nbsp;</span>
                <span class="a4-actions">
                <button type="submit" class="a4-btn a4-btn-small" name="ClassAttributeButton" value="on">{'Allow here'|i18n( 'design/admin/customtag' )}</button>
                <button type="submit" class="a4-btn a4-btn-small" name="ClassAttributeButton" value="off">{'Do not offer here'|i18n( 'design/admin/customtag' )}</button>
                </span>
            </div>
        </form>
        <p class="a4-help">{'A class attribute without a list is offered every tag of the site. Not offering a tag in it starts its list with the other tags the site offers.'|i18n( 'design/admin/customtag' )}</p>
        {/if}
        <p class="a4-help">{'Written to content.ini of the chosen settings through the INI editor, after you verified it is you.'|i18n( 'design/admin/customtag' )}</p>
    </div>
</section>
</div>

<section class="a4-card a4-section" aria-labelledby="customtag-roles">
    <div class="a4-card-head"><h2 class="a4-h3 a4-card-title" id="customtag-roles">{'Roles'|i18n( 'design/admin/customtag' )}</h2>
        <p class="a4-meta">{if $settings.role_policy}{'Editors are offered this tag only when one of their roles grants it.'|i18n( 'design/admin/customtag' )}{else}{'The roles do not decide which tags editors are offered (the choice for the site is off).'|i18n( 'design/admin/customtag' )}{/if}</p></div>
    {if $roles|count}
    <div class="a4-table-wrap" role="region" aria-labelledby="customtag-roles" tabindex="0">
    <table class="a4-table">
        <thead><tr><th scope="col">{'Role'|i18n( 'design/admin/customtag' )}</th><th scope="col">{'Policy'|i18n( 'design/admin/customtag' )}</th><th scope="col">{'Grants this tag'|i18n( 'design/admin/customtag' )}</th></tr></thead>
        <tbody>
        {foreach $roles as $r}
        <tr><td><a href={concat( 'role/view/', $r.role_id )|ezurl}>{$r.role|wash}</a></td>
            <td><code class="a4-code">{$r.function|wash}</code>{if $r.tags|count} <span class="a4-meta">{'Tag: %tags'|i18n( 'design/admin/customtag',, hash( '%tags', $r.tags|implode( ', ' ) ) )|wash}</span>{/if}</td>
            <td>{if $r.grants}<span class="a4-tag is-ok">{'Yes'|i18n( 'design/admin/customtag' )}</span>{else}<span class="a4-tag is-mono">{'No'|i18n( 'design/admin/customtag' )}</span>{/if}</td></tr>
        {/foreach}
        </tbody>
    </table>
    </div>
    {else}
    <div class="a4-card-body"><p class="a4-empty">{'No role has a customtag policy.'|i18n( 'design/admin/customtag' )}</p></div>
    {/if}
    <div class="a4-card-foot"><a href={'role/list'|ezurl}>{'Roles and policies'|i18n( 'design/admin/customtag' )}</a></div>
</section>

<div class="a4-grid a4-setup-customtag-columns">
<section class="a4-card a4-section" aria-labelledby="customtag-presets">
    <div class="a4-card-head"><h2 class="a4-h3 a4-card-title" id="customtag-presets">{'Presets'|i18n( 'design/admin/customtag' )}</h2></div>
    <div class="a4-card-body">
    {if $presets|count}
        <ul class="a4-plain a4-stack">
        {foreach $presets as $p}<li><strong>{$p.label|wash}</strong> <code class="a4-code">{$p.id|wash}</code>{if $p.description} <span class="a4-meta">{$p.description|wash}</span>{/if}</li>{/foreach}
        </ul>
    {else}
        <p class="a4-empty">{'No preset for this tag.'|i18n( 'design/admin/customtag' )}</p>
    {/if}
    </div>
    <div class="a4-card-foot"><a href={concat( 'customtag/presets', $scope_part, '/(tag)/', $tag.name )|ezurl}>{'Manage the presets'|i18n( 'design/admin/customtag' )}</a></div>
</section>

<section class="a4-card a4-section" aria-labelledby="customtag-usage">
    <div class="a4-card-head"><h2 class="a4-h3 a4-card-title" id="customtag-usage">{'Uses'|i18n( 'design/admin/customtag' )}</h2></div>
    <div class="a4-card-body">
    {if $usage}
        <p>{'%count uses in %objects objects.'|i18n( 'design/admin/customtag',, hash( '%count', $usage.count, '%objects', $usage.objects ) )}</p>
        {include uri='design:customtag/objects.tpl' objects=$objects}
    {elseif $scanned_at}
        <p class="a4-empty">{'Not used in the content of the last scan.'|i18n( 'design/admin/customtag' )}</p>
    {else}
        <p class="a4-empty">{'No usage scan yet.'|i18n( 'design/admin/customtag' )}</p>
    {/if}
    </div>
    <div class="a4-card-foot"><a href={'customtag/usage'|ezurl}>{'Usage report'|i18n( 'design/admin/customtag' )}</a></div>
</section>
</div>

</div>
{ezscript( array( 'page/customtag_preview.js' ) )}
{undef $scope_part $here $preview}
