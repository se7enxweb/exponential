{* A Setup function that writes code or settings files, on an installation with a read-only code directory
   (expWritableDir::guardView(), Redmine #16915): it says so and offers no form. *}
<div class="message-warning">
    <h2>{'Read-only installation'|i18n( 'kernel/setup' )}</h2>
    <p>{$message|wash}</p>
</div>
