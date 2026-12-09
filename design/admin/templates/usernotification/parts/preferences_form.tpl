{* The notice and the form of the notification channel page, shared by admin4 (usernotification/preferences.tpl) and
   the old admin design. Variables: items, saved (see usernotification/preferences.tpl). Only shared components
   (a4-notice, a4-table, a4-chips, a4-badge, a4-btn), no styles of its own. The same file is in design/admin4 and
   design/admin (admin4 is self-contained). *}
{def $channel_names = hash( 'system', 'List in the administration'|i18n( 'design/admin/usernotification' ),
                            'email', 'E-mail'|i18n( 'design/admin/usernotification' ),
                            'browser', 'Browser notice'|i18n( 'design/admin/usernotification' ),
                            'log', 'Log'|i18n( 'design/admin/usernotification' ),
                            'chat', 'Chat'|i18n( 'design/admin/usernotification' ),
                            'sms', 'SMS'|i18n( 'design/admin/usernotification' ),
                            'push', 'Push'|i18n( 'design/admin/usernotification' ) )
     $optional = 0}
{foreach $items as $item}{foreach $item.channels as $channel}{if $channel.required|not}{set $optional = $optional|inc}{/if}{/foreach}{/foreach}

{if $saved|eq( 'saved' )}
    <div class="a4-notice is-ok" role="status"><p>{'Your choices have been saved.'|i18n( 'design/admin/usernotification' )}</p></div>
{elseif $saved|eq( 'refused' )}
    <div class="a4-notice is-warn" role="alert"><p>{'Some of your choices could not be saved. The page shows what is stored now.'|i18n( 'design/admin/usernotification' )}</p></div>
{/if}

{if $items|count|eq( 0 )}
    <div class="a4-empty">
        <h2 class="a4-h2">{'No kinds of notification'|i18n( 'design/admin/usernotification' )}</h2>
        <p>{'This site sends no notifications at the moment.'|i18n( 'design/admin/usernotification' )}</p>
    </div>
{else}
{if $optional|eq( 0 )}
    <p class="a4-help">{'Nothing to switch at the moment: this site sends every kind of notification only to the list.'|i18n( 'design/admin/usernotification' )}</p>
{/if}
    <form method="post" action={'usernotification/preferences'|ezurl}>
        <div class="a4-table-wrap">
            <table class="a4-table">
                <thead>
                    <tr>
                        <th scope="col">{'Kind of notification'|i18n( 'design/admin/usernotification' )}</th>
                        <th scope="col">{'Channels'|i18n( 'design/admin/usernotification' )}</th>
                    </tr>
                </thead>
                <tbody>
{foreach $items as $item}
                    <tr>
                        <th scope="row"><span class="a4-notif-title">{$item.label|wash}</span><span class="a4-notif-meta">{$item.type|wash}</span></th>
                        <td>
                            <ul class="a4-chips" aria-label="{'Channels for %kind'|i18n( 'design/admin/usernotification',, hash( '%kind', $item.label ) )|wash}">
{foreach $item.channels as $channel}
                                <li>
{if $channel.required}
                                    <label class="a4-chip"><input type="checkbox" checked="checked" disabled="disabled" /><span>{if is_set( $channel_names[$channel.channel] )}{$channel_names[$channel.channel]}{else}{$channel.channel|wash}{/if}</span></label>
                                    <span class="a4-badge is-info">{'Always on'|i18n( 'design/admin/usernotification' )}</span>
{else}
                                    <input type="hidden" name="Shown[{$item.type|wash}][{$channel.channel|wash}]" value="1" />
                                    <label class="a4-chip"><input type="checkbox" name="On[{$item.type|wash}][{$channel.channel|wash}]" value="1"{if $channel.enabled} checked="checked"{/if} /><span>{if is_set( $channel_names[$channel.channel] )}{$channel_names[$channel.channel]}{else}{$channel.channel|wash}{/if}</span></label>
{if $channel.available|not}
                                    <span class="a4-badge is-warn">{'Not set up on this site'|i18n( 'design/admin/usernotification' )}</span>
{/if}
{/if}
                                </li>
{/foreach}
                            </ul>
                        </td>
                    </tr>
{/foreach}
                </tbody>
            </table>
        </div>
{if $optional|gt( 0 )}
        <div class="a4-actions">
            <button class="a4-btn a4-btn-primary" type="submit" name="StoreButton" value="1"><span class="a4-icon a4-bi-floppy" aria-hidden="true"></span>{'Save my choices'|i18n( 'design/admin/usernotification' )}</button>
        </div>
{/if}
    </form>
{/if}
{undef $channel_names $optional}
