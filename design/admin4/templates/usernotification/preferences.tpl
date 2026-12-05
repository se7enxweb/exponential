{* The channels the current user gets each notification type on (usernotification/preferences). Variables: items (from
   expUserNotificationPreferences::overview(): type, label, channels: hash( channel, enabled, required, available )),
   saved ('saved', 'refused' or ''). The form posts On[<type>][<channel>] for the checked boxes and Shown[<type>][<channel>]
   for every switch it carries to usernotification/preferences; the form token is added by the output filter. The
   list (system) is always on and drawn as a switch that cannot be changed; a channel the site has not set up is shown
   as such. The form is parts/preferences_form.tpl (the same file in design/admin). *}
<div class="a4-page a4-notif-prefs" id="usernotification-preferences">

    <div class="a4-page-head">
        <h1>{'Notification channels'|i18n( 'design/admin/usernotification' )}</h1>
        <p class="a4-help">{'This site decides where each kind of notification is sent. Here you can switch off the channels you do not want for your account. The list of notifications in the administration always stays on.'|i18n( 'design/admin/usernotification' )}</p>
        <p><a href={'usernotification/list'|ezurl}>{'All notifications'|i18n( 'design/admin/usernotification' )}</a></p>
    </div>

{include uri='design:usernotification/parts/preferences_form.tpl' items=$items saved=$saved}

</div>
