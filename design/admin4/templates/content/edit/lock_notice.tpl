{* Content edit locks (content.ini [EditLockSettings]): on the edit form, a word when the editor's lock was broken by
   an administrator or another user holds the object now. Nothing otherwise, and nothing while locks are off. *}
{if and( is_set( $content_lock_warning ), $content_lock_warning )}
<div class="a4-notice is-warn" role="status">
{if eq( $content_lock_warning, 'broken' )}
    <p><strong>{'Your edit lock was broken by an administrator.'|i18n( 'design/standard/content/edit_locked' )}</strong></p>
    <p>{'Somebody may have edited the object meanwhile; check before publishing. You hold the lock again.'|i18n( 'design/standard/content/edit_locked' )}</p>
{else}
    <p><strong>{'%name is editing this now.'|i18n( 'design/standard/content/edit_locked',, hash( '%name', $content_lock.userName|wash ) )}</strong></p>
    <p>{'%name holds the edit lock until %expires. Your changes stay in your draft; publishing is not blocked.'|i18n( 'design/standard/content/edit_locked',, hash( '%name', $content_lock.userName|wash, '%expires', $content_lock.expires|l10n( shortdatetime ) ) )}</p>
{/if}
</div>
{/if}
