{* Content edit locks (content.ini [EditLockSettings]): on the edit form, a word when the editor's lock was broken by
   an administrator or another user holds the object now. Nothing otherwise, and nothing while locks are off. *}
{if and( is_set( $content_lock_warning ), $content_lock_warning )}
<div class="message-warning">
{if eq( $content_lock_warning, 'broken' )}
<h2>{'Your edit lock was broken by an administrator. Check the object before publishing.'|i18n( 'design/standard/content/edit_locked' )}</h2>
{else}
<h2>{'%name holds the edit lock until %expires. Your changes stay in your draft.'|i18n( 'design/standard/content/edit_locked',, hash( '%name', $content_lock.userName|wash, '%expires', $content_lock.expires|l10n( shortdatetime ) ) )}</h2>
{/if}
</div>
{/if}
