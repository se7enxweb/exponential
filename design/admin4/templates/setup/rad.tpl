{* The RAD tools.

   The total of the extension points first (rad_total.tpl), then the points explained by hand, whether or not there
   is a tool for them: what each is for, where the code goes, and what registers it - which is the part that is
   otherwise only discoverable by reading the kernel. The survey (setup/radsurvey) lists every point. *}


<div class="context-block a4-page a4-setup-rad">

{* DESIGN: Header START *}<div class="box-header"><div class="box-ml">
<h1 class="context-title">{'Rapid Application Development Tools'|i18n( 'design/admin/setup/rad' )}</h1>
{* DESIGN: Mainline *}<div class="header-mainline"></div>
{* DESIGN: Header END *}</div></div>

{* DESIGN: Content START *}<div class="box-ml"><div class="box-mr"><div class="box-content">

{include uri='design:setup/rad_total.tpl' rad_numbers=$rad_numbers}

<div class="a4-setup-wz-summary">
    <a class="a4-btn" href={'setup/radsurvey'|ezurl}>{'Extension point survey'|i18n( 'design/admin/setup/rad' )}</a>
    <span class="a4-meta">{'The rest are documented, and each is a tool waiting to be written.'|i18n( 'design/admin/setup/rad' )}</span>
{if ne( $rad_filter, 'all' )}
    <span class="a4-meta">{'Showing %shown of them.'|i18n( 'design/admin/setup/rad',, hash( '%shown', $rad_shown ) )}</span>
{/if}
</div>

{* Narrowing as you type. Everything is already on the page, so this hides
   cards rather than fetching anything - which means it also works on a filtered
   list and needs no address of its own. With javascript off the box never
   appears and the links below still do the job. *}
<div class="a4-searchrow a4-setup-rad-find" id="radFind" hidden>
    <input type="text" class="a4-input" id="radFindInput" autocomplete="off" aria-label="{'Find'|i18n( 'design/admin/setup/rad' )|wash}"
           placeholder="{'Type to narrow: a name, a setting, a class, a file'|i18n( 'design/admin/setup/rad' )}" />
    <button type="button" class="a4-btn a4-btn-small a4-btn-icon" id="radFindClear" title="{'Clear'|i18n( 'design/admin/setup/rad' )}">&times;</button>
    <span class="a4-setup-rad-find-count a4-meta" id="radFindCount" aria-live="polite" data-text="{'%shown of %count'|i18n( 'design/admin/setup/rad' )|wash}"></span>
</div>

{* Which of them to list. Links rather than a script, so a filtered list can be
   linked to, comes back the same, and works with javascript switched off. *}
<div class="context-toolbar a4-setup-rad-filter"><div class="button-left">
<p class="table-preferences">
{foreach $rad_filters as $rad_option}
    {if $rad_option.current}<span class="current">{$rad_option.label|i18n( 'design/admin/setup/rad' )|wash} ({$rad_option.count})</span>
    {else}<a href={$rad_option.url|ezurl}>{$rad_option.label|i18n( 'design/admin/setup/rad' )|wash} ({$rad_option.count})</a>{/if}
{/foreach}
</p>
</div></div>

<div class="a4-setup-rad-groups">

{if $rad_groups|count|eq( 0 )}
<div class="block"><p>{'Nothing matches that.'|i18n( 'design/admin/setup/rad' )}</p></div>
{/if}

{foreach $rad_groups as $rad_group}
<div class="a4-setup-rad-group">
    <h2>{$rad_group.title|i18n( 'design/admin/setup/rad' )|wash}</h2>
    <span class="a4-meta">{$rad_group.description|i18n( 'design/admin/setup/rad' )|wash}</span>

    {foreach $rad_group.points as $rad_point}
    <div class="a4-card a4-setup-rad-point{if $rad_point.tool} is-ok{/if}">
        <div class="a4-title-row">
            <h3>{if $rad_point.tool}<a class="a4-setup-rad-open" href={concat( '/', $rad_point.tool )|ezurl}>{$rad_point.title|i18n( 'design/admin/setup/rad' )|wash}</a>{else}{$rad_point.title|i18n( 'design/admin/setup/rad' )|wash}{/if}</h3>
            {if $rad_point.tool}
            <span class="a4-tag is-ok">{'tool available'|i18n( 'design/admin/setup/rad' )}</span>
            {else}
            <span class="a4-tag">{'no tool yet'|i18n( 'design/admin/setup/rad' )}</span>
            {/if}
            <span class="a4-tag">{$rad_point.mechanism|wash}</span>
        </div>

        <div class="a4-setup-rad-point-what">{$rad_point.what|i18n( 'design/admin/setup/rad' )|wash}</div>

        <div class="a4-setup-wz-facts">
            <div class="a4-setup-wz-fact"><b>{'Code'|i18n( 'design/admin/setup/rad' )}</b><span><code>{$rad_point.where|wash}</code></span></div>
            <div class="a4-setup-wz-fact"><b>{'Registered by'|i18n( 'design/admin/setup/rad' )}</b><span>{$rad_point.register|wash}</span></div>
            <div class="a4-setup-wz-fact"><b>{'Contract'|i18n( 'design/admin/setup/rad' )}</b><span><code>{$rad_point.contract|wash}</code></span></div>
            <div class="a4-setup-wz-fact"><b>{'Kernel'|i18n( 'design/admin/setup/rad' )}</b><span class="a4-meta"><code>{$rad_point.source|wash}</code></span></div>
        </div>
    </div>
    {/foreach}
</div>
{/foreach}

</div>

<div class="a4-card is-soft a4-setup-rad-legend">
<h2>{'How things are registered'|i18n( 'design/admin/setup/rad' )}</h2>
<dl>
{foreach $rad_mechanisms as $rad_key => $rad_text}
    <dt>{$rad_key|wash}</dt>
    <dd>{$rad_text|i18n( 'design/admin/setup/rad' )|wash}</dd>
{/foreach}
</dl>
</div>

<p class="a4-meta a4-setup-rad-find-none" id="radFindNone" hidden>{'Nothing here matches that. The survey beside this list is larger and searchable too.'|i18n( 'design/admin/setup/rad' )}</p>

{* DESIGN: Content END *}</div></div></div>

</div>

{ezscript( array( 'page/setup_rad.js' ) )}
