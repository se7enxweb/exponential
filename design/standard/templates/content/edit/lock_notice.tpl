{* Content edit locks (content.ini [EditLockSettings]): on the edit form, a word when the editor's lock was broken by
   an administrator or another user holds the object now. Nothing otherwise, and nothing while locks are off. *}
{if and( is_set( $content_lock_warning ), $content_lock_warning )}
<div class="message-warning">
{if eq( $content_lock_warning, 'broken' )}
<h2>{'Your edit lock was broken by an administrator.'|i18n( 'design/standard/content/edit_locked' )}</h2>
<p>{'Somebody may have edited the object meanwhile; check before publishing. You hold the lock again.'|i18n( 'design/standard/content/edit_locked' )}</p>
{else}
<h2>{'%name is editing this now.'|i18n( 'design/standard/content/edit_locked',, hash( '%name', $content_lock.userName|wash ) )}</h2>
<p>{'%name holds the edit lock until %expires. Your changes stay in your draft; publishing is not blocked.'|i18n( 'design/standard/content/edit_locked',, hash( '%name', $content_lock.userName|wash, '%expires', $content_lock.expires|l10n( shortdatetime ) ) )}</p>
{/if}
</div>
{/if}
