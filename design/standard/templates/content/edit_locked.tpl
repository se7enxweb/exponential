{* Shown instead of the edit form while another user holds the edit lock of the object in the language (content edit
   locks, content.ini [EditLockSettings]). Says who and until when; View opens the object read-only, and a user with
   content/unlock may break the lock (BreakEditLockButton), which the view audits and tells the holder about. *}
<form method="post" action={concat( '/content/edit/', $object.id, '/', $edit_version, '/', $edit_language, '/' )|ezurl}>

<div class="maincontentheader">
<h1>{'Edit %1'|i18n( 'design/standard/content/edit_locked',, array( $object.name|wash ) )}</h1>
</div>

<div class="message-warning">
<h2>{'%name is editing this since %since.'|i18n( 'design/standard/content/edit_locked',, hash( '%name', $content_lock.userName|wash, '%since', $content_lock.acquired|l10n( shortdatetime ) ) )}</h2>
<p>{'The lock ends at %expires unless they store their draft again. You may view the object meanwhile.'|i18n( 'design/standard/content/edit_locked',, hash( '%expires', $content_lock.expires|l10n( shortdatetime ) ) )}</p>
{if $can_unlock}
<p>{'Breaking the lock lets you edit now; %name is told at their next store.'|i18n( 'design/standard/content/edit_locked',, hash( '%name', $content_lock.userName|wash ) )}</p>
{/if}
</div>

<div class="buttonblock">
{if $object.main_node_id}
<a class="button" href={concat( '/content/view/full/', $object.main_node_id )|ezurl}>{'View'|i18n( 'design/standard/content/edit_locked' )}</a>
{/if}
{if $can_unlock}
<input class="button" type="submit" name="BreakEditLockButton" value="{'Break the lock and edit'|i18n( 'design/standard/content/edit_locked' )}" />
{/if}
</div>

</form>
