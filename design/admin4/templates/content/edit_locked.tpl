{* Shown instead of the edit form while another user holds the edit lock of the object in the language (content edit
   locks, content.ini [EditLockSettings]). Says who and until when; View opens the object read-only, and a user with
   content/unlock may break the lock (BreakEditLockButton), which the view audits and tells the holder about. *}
<form method="post" action={concat( '/content/edit/', $object.id, '/', $edit_version, '/', $edit_language, '/' )|ezurl} class="a4-page a4-standalone">
<div class="context-block">

<div class="box-header"><div class="box-ml">
<h1 class="context-title">{'Edit <%object_name> [%class_name]'|i18n( 'design/admin/content/edit',, hash( '%object_name', $object.name, '%class_name', $object.class_name ) )|wash}</h1>
</div></div>

<div class="box-bc"><div class="box-ml"><div class="box-content">

<div class="a4-notice is-warn" role="status">
    <p><strong>{'%name has been editing this since %since. The lock ends at %expires.'|i18n( 'design/standard/content/edit_locked',, hash( '%name', $content_lock.userName|wash, '%since', $content_lock.acquired|l10n( shortdatetime ), '%expires', $content_lock.expires|l10n( shortdatetime ) ) )}</strong></p>
</div>

<div class="a4-toolbar is-bottom">
    <div class="a4-actions">
        {if $object.main_node_id}
        <a class="a4-btn" href={concat( '/content/view/full/', $object.main_node_id )|ezurl}><span class="a4-icon a4-bi-box-arrow-in-right" aria-hidden="true"></span>{'View'|i18n( 'design/admin/content/edit' )}</a>
        {/if}
        {if $can_unlock}
        <button class="a4-btn a4-btn-primary" type="submit" name="BreakEditLockButton" value="1"><span class="a4-icon a4-bi-pencil" aria-hidden="true"></span>{'Break the lock and edit'|i18n( 'design/standard/content/edit_locked' )}</button>
        {/if}
    </div>
</div>

</div></div></div>
</div>
</form>
