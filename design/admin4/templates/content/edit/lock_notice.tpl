{* Content edit locks (content.ini [EditLockSettings]): on the edit form, a word when the editor's lock was broken by
   an administrator or another user holds the object now. Nothing otherwise, and nothing while locks are off. *}
{if and( is_set( $content_lock_warning ), $content_lock_warning )}
<div class="a4-notice is-warn" role="status">
{if eq( $content_lock_warning, 'broken' )}
    <p><strong>{'Your edit lock was broken by an administrator. Check the object before publishing.'|i18n( 'design/standard/content/edit_locked' )}</strong></p>
{else}
    <p><strong>{'%name holds the edit lock until %expires. Your changes stay in your draft.'|i18n( 'design/standard/content/edit_locked',, hash( '%name', $content_lock.userName|wash, '%expires', $content_lock.expires|l10n( shortdatetime ) ) )}</strong></p>
{/if}
</div>
{/if}
