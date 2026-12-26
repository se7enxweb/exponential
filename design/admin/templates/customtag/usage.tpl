{* The usage report of Setup > Custom tags (customtag/usage): the last scan (exp:customtag:scan --save or the button).

   Variables: report (schema, scanned_at, attributes, attributes_with_tags, uses, unknown, off) or null, rows (name,
   count, objects, object_ids, defined, alias_of, library, off), messages.

   The same file is in design/admin and design/admin4. Guide: doc/eng-us/features/6.0/custom-tag-admin.md *}
<div class="a4-page a4-setup-customtag" id="exp-customtag-usage">

<div class="a4-pagehead">
    <div class="a4-pagehead-main">
        <p class="a4-pagehead-pre"><a href={'customtag/catalog'|ezurl}>{'Custom tags'|i18n( 'design/admin/customtag' )}</a></p>
        <h1 class="a4-pagehead-title context-title">{'Usage'|i18n( 'design/admin/customtag' )}</h1>
        <p class="a4-pagehead-sub">{'Which custom tags the published content uses. The scan reads the current version of every rich text and changes nothing.'|i18n( 'design/admin/customtag' )}</p>
    </div>
    <form method="post" action={'customtag/usage'|ezurl} class="a4-pagehead-actions">
        <button type="submit" class="a4-btn a4-btn-primary" name="ScanButton" value="1"><span class="a4-icon a4-bi-arrow-repeat" aria-hidden="true"></span>{'Scan now'|i18n( 'design/admin/customtag' )}</button>
    </form>
</div>

{include uri='design:customtag/messages.tpl' messages=$messages}

{if $report}
<div class="a4-figures a4-section">
    <div class="a4-figure"><span class="a4-num">{$report.uses|wash}</span> <span class="a4-meta">{'uses'|i18n( 'design/admin/customtag' )}</span></div>
    <div class="a4-figure"><span class="a4-num">{$rows|count}</span> <span class="a4-meta">{'tags used'|i18n( 'design/admin/customtag' )}</span></div>
    <div class="a4-figure"><span class="a4-num">{$report.attributes_with_tags|wash}</span> <span class="a4-meta">{'of %count rich texts'|i18n( 'design/admin/customtag',, hash( '%count', $report.attributes ) )}</span></div>
    <div class="a4-figure"><span class="a4-num">{$report.unknown|count}</span> <span class="a4-meta">{'unknown'|i18n( 'design/admin/customtag' )}</span></div>
    <div class="a4-figure"><span class="a4-num">{$report.off|count}</span> <span class="a4-meta">{'used but switched off'|i18n( 'design/admin/customtag' )}</span></div>
</div>
{if $report.unknown|count}<div class="a4-notice is-warn" role="status"><p class="a4-notice-title">{'Tags content.ini does not define'|i18n( 'design/admin/customtag' )}</p><p>{'They render as plain text: an extension that was removed, or a name that changed. Add an alias or the definition. %names'|i18n( 'design/admin/customtag',, hash( '%names', $report.unknown|implode( ', ' ) ) )|wash}</p></div>{/if}
{if $report.off|count}<div class="a4-notice is-info" role="status"><p class="a4-notice-title">{'Used but switched off'|i18n( 'design/admin/customtag' )}</p><p>{'What is stored still renders and stays editable; editors are only no longer offered these tags for new content. %names'|i18n( 'design/admin/customtag',, hash( '%names', $report.off|implode( ', ' ) ) )|wash}</p></div>{/if}

<section class="a4-card is-flush a4-section" aria-labelledby="customtag-usage-list">
    <div class="a4-card-head"><h2 class="a4-h3 a4-card-title" id="customtag-usage-list">{'Tags'|i18n( 'design/admin/customtag' )}</h2>
        <p class="a4-meta">{'Scanned %date.'|i18n( 'design/admin/customtag',, hash( '%date', $report.scanned_at|l10n( 'shortdatetime' ) ) )}</p></div>
    {if $rows|count}
    <div class="a4-table-wrap" role="region" aria-labelledby="customtag-usage-list" tabindex="0">
    <table class="a4-table">
        <thead><tr>
            <th scope="col">{'Tag'|i18n( 'design/admin/customtag' )}</th>
            <th scope="col" class="a4-num">{'Uses'|i18n( 'design/admin/customtag' )}</th>
            <th scope="col" class="a4-num">{'Objects'|i18n( 'design/admin/customtag' )}</th>
            <th scope="col">{'State'|i18n( 'design/admin/customtag' )}</th>
        </tr></thead>
        <tbody>
        {foreach $rows as $r}
        <tr>
            <td>{if $r.library}<a href={concat( 'customtag/tag/', cond( $r.alias_of, $r.alias_of, $r.name ) )|ezurl}><code class="a4-code">{$r.name|wash}</code></a>{else}<code class="a4-code">{$r.name|wash}</code>{/if}</td>
            <td class="a4-num">{$r.count|wash}</td>
            <td class="a4-num">{$r.objects|wash}</td>
            <td><span class="a4-badges">
                {if $r.defined|not}<span class="a4-badge is-bad">{'unknown'|i18n( 'design/admin/customtag' )}</span>{/if}
                {if $r.alias_of}<span class="a4-badge is-info">{'alias of %tag'|i18n( 'design/admin/customtag',, hash( '%tag', $r.alias_of ) )|wash}</span>{/if}
                {if $r.library}<span class="a4-badge">{'library'|i18n( 'design/admin/customtag' )}</span>{/if}
                {if $r.off}<span class="a4-badge is-warn">{'switched off'|i18n( 'design/admin/customtag' )}</span>{/if}
            </span></td>
        </tr>
        {/foreach}
        </tbody>
    </table>
    </div>
    {else}
    <div class="a4-card-body"><p class="a4-empty">{'The content uses no custom tag.'|i18n( 'design/admin/customtag' )}</p></div>
    {/if}
</section>
{else}
<div class="a4-notice is-info" role="status"><p>{'No scan yet. Scan now, or run ./console exp:customtag:scan --save.'|i18n( 'design/admin/customtag' )}</p></div>
{/if}

</div>
