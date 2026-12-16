{* The notifications of the current user (usernotification/list). Variables: notifications (rows: id, type, label,
   title, text, url, created, read), notification_count, filter (type, source, state, from, to, offset), limit,
   type_labels (type => label), page_uri, view_parameters. Every form is posted to usernotification/action, which
   answers with a redirect to the same list; the form token is added to each post form by the output filter. *}
<div class="a4-page a4-notif-list" id="usernotification-list">

    <div class="a4-page-head">
        <h1>{'Notifications'|i18n( 'design/admin/usernotification' )}</h1>
        <p><a href={'usernotification/preferences'|ezurl}>{'Notification channels'|i18n( 'design/admin/usernotification' )}</a></p>
    </div>

    <form class="a4-filterbar" method="post" action={'usernotification/action'|ezurl}>
        <input type="hidden" name="source" value="{$filter.source|wash}" />
        <div class="a4-field">
            <label for="usernotification-type">{'Type'|i18n( 'design/admin/usernotification' )}</label>
            <select id="usernotification-type" name="type">
                <option value=""{if $filter.type|eq( '' )} selected="selected"{/if}>{'All types'|i18n( 'design/admin/usernotification' )}</option>
{foreach $type_labels as $identifier => $label}
                <option value="{$identifier|wash}"{if $filter.type|eq( $identifier )} selected="selected"{/if}>{$label|wash}</option>
{/foreach}
            </select>
        </div>
        <fieldset class="a4-field">
            <legend>{'State'|i18n( 'design/admin/usernotification' )}</legend>
            <div class="a4-chips">
                <label class="a4-chip"><input type="radio" name="state" value="all"{if $filter.state|eq( 'all' )} checked="checked"{/if} /><span>{'All'|i18n( 'design/admin/usernotification' )}</span></label>
                <label class="a4-chip"><input type="radio" name="state" value="unread"{if $filter.state|eq( 'unread' )} checked="checked"{/if} /><span>{'Unread'|i18n( 'design/admin/usernotification' )}</span></label>
                <label class="a4-chip"><input type="radio" name="state" value="read"{if $filter.state|eq( 'read' )} checked="checked"{/if} /><span>{'Read'|i18n( 'design/admin/usernotification' )}</span></label>
            </div>
        </fieldset>
        <div class="a4-field">
            <label for="usernotification-from">{'From'|i18n( 'design/admin/usernotification' )}</label>
            <input id="usernotification-from" type="date" name="from" value="{$filter.from|wash}" />
        </div>
        <div class="a4-field">
            <label for="usernotification-to">{'To'|i18n( 'design/admin/usernotification' )}</label>
            <input id="usernotification-to" type="date" name="to" value="{$filter.to|wash}" />
        </div>
        <div class="a4-actions">
            <button class="a4-btn" type="submit" name="Action" value="filter"><span class="a4-icon a4-bi-search" aria-hidden="true"></span>{'Apply filter'|i18n( 'design/admin/usernotification' )}</button>
        </div>
    </form>

{if $notifications|count|gt( 0 )}
    <div class="a4-notif-bar">
        <p class="a4-help">{'%count notifications'|i18n( 'design/admin/usernotification',, hash( '%count', $notification_count ) )}</p>
        <form method="post" action={'usernotification/action'|ezurl}>
{foreach $filter as $key => $value}
            <input type="hidden" name="{$key|wash}" value="{$value|wash}" />
{/foreach}
            <button class="a4-btn" type="submit" name="Action" value="readall"><span class="a4-icon a4-bi-check-circle-fill" aria-hidden="true"></span>{'Mark all as read'|i18n( 'design/admin/usernotification' )}</button>
        </form>
    </div>

    <div class="a4-table-wrap">
        <table class="a4-table">
            <thead>
                <tr>
                    <th scope="col">{'Status'|i18n( 'design/admin/usernotification' )}</th>
                    <th scope="col">{'Title'|i18n( 'design/admin/usernotification' )}</th>
                    <th scope="col">{'Text'|i18n( 'design/admin/usernotification' )}</th>
                    <th scope="col">{'Date'|i18n( 'design/admin/usernotification' )}</th>
                    <th scope="col">{'Actions'|i18n( 'design/admin/usernotification' )}</th>
                </tr>
            </thead>
            <tbody>
{foreach $notifications as $row}
                <tr{if $row.read|not} class="is-unread"{/if}>
                    <td class="a4-notif-state">{if $row.read}<span class="a4-badge">{'Read'|i18n( 'design/admin/usernotification' )}</span>{else}<span class="a4-badge is-accent">{'New'|i18n( 'design/admin/usernotification' )}</span>{/if}</td>
                    <td><span class="a4-notif-title">{if $row.url}<a href={$row.url|ezurl}>{$row.title|wash}</a>{else}{$row.title|wash}{/if}</span><span class="a4-notif-meta">{$row.label|wash}</span></td>
                    <td>{$row.text|wash}</td>
                    <td>{$row.created|l10n( 'shortdatetime' )}</td>
                    <td>
                        <form class="a4-notif-actions" method="post" action={'usernotification/action'|ezurl}>
                            <input type="hidden" name="ID" value="{$row.id}" />
{foreach $filter as $key => $value}
                            <input type="hidden" name="{$key|wash}" value="{$value|wash}" />
{/foreach}
{if $row.read}
                            <button class="a4-btn a4-btn-small" type="submit" name="Action" value="unread"><span class="a4-icon a4-bi-arrow-counterclockwise" aria-hidden="true"></span>{'Mark as unread'|i18n( 'design/admin/usernotification' )}</button>
{else}
                            <button class="a4-btn a4-btn-small" type="submit" name="Action" value="read"><span class="a4-icon a4-bi-check-circle-fill" aria-hidden="true"></span>{'Mark as read'|i18n( 'design/admin/usernotification' )}</button>
{/if}
                            <button class="a4-btn a4-btn-small a4-btn-outline-danger" type="submit" name="Action" value="delete" data-a4-confirm="{'Delete this notification?'|i18n( 'design/admin/usernotification' )|wash}"><span class="a4-icon a4-bi-trash" aria-hidden="true"></span>{'Delete'|i18n( 'design/admin/usernotification' )}</button>
                        </form>
                    </td>
                </tr>
{/foreach}
            </tbody>
        </table>
    </div>

    {include name=Navigator uri='design:navigator/google.tpl' page_uri=$page_uri item_count=$notification_count
             view_parameters=$view_parameters item_limit=$limit}
{else}
    <div class="a4-empty">
        <h2 class="a4-h2">{'No notifications found'|i18n( 'design/admin/usernotification' )}</h2>
        <p>{'Nothing matches the filter, or nothing has been sent to you yet.'|i18n( 'design/admin/usernotification' )}</p>
    </div>
{/if}

</div>
