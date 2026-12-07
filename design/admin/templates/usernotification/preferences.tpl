{* The channels the current user gets each notification type on (usernotification/preferences), in the old admin
   design: the title in the admin's context block, the shared notice and form (parts/preferences_form.tpl) below it.
   Variables: items, saved (see design/admin4/templates/usernotification/preferences.tpl). *}
<div class="context-block a4-notif-prefs" id="usernotification-preferences">
{* DESIGN: Header START *}<div class="box-header"><div class="box-ml">
<h1 class="context-title">{'Notification channels'|i18n( 'design/admin/usernotification' )}</h1>
{* DESIGN: Mainline *}<div class="header-mainline"></div>
{* DESIGN: Header END *}</div></div>
{* DESIGN: Content START *}<div class="box-content">
<div class="block a4-inset">
    <p class="a4-help">{'This site decides where each kind of notification is sent. Here you can switch off the channels you do not want for your account. The list of notifications in the administration always stays on.'|i18n( 'design/admin/usernotification' )}</p>
    <p><a href={'usernotification/list'|ezurl}>{'All notifications'|i18n( 'design/admin/usernotification' )}</a></p>

{include uri='design:usernotification/parts/preferences_form.tpl' items=$items saved=$saved}
</div>
{* DESIGN: Content END *}</div>
</div>
