{* The package upload (package/upload).

   What an upload does and what it checks, the errors of the last attempt, and the file field. The archive is
   inspected before anything of it is written (eZPackageUploadInspector); the limits come from the view
   (upload_limits). POST names as before: PackageBinaryFile, UploadPackageButton, UploadCancelButton.
   Guide: doc/eng-us/guides/packages.md *}
{def $limits = first_set( $upload_limits, false() )}

<div class="context-block a4-page">

<div class="box-header"><div class="box-ml">
<h1 class="context-title">{'Upload package'|i18n('design/admin/package')}</h1>
</div></div>

<div class="box-bc"><div class="box-ml"><div class="box-content">

{if $error_list}
<div class="a4-notice is-bad" role="alert">
    <p><strong>{'The package was not imported.'|i18n('design/admin/package')}</strong></p>
    <ul>
    {foreach $error_list as $error}
        <li>{$error.description|wash}{if is_set( $error.details )}<ul class="exp-validation-errors">{foreach $error.details as $detail}<li><code>{$detail|wash}</code></li>{/foreach}</ul>{/if}</li>
    {/foreach}
    </ul>
</div>
{/if}

<p class="a4-intro">{'Import a package exported from this or another installation. It is added to the repository its vendor names ("local" when it names none) and is not installed yet: a package with install items opens its install step next, any other its page.'|i18n('design/admin/package')}</p>

<form enctype="multipart/form-data" method="post" action={'package/upload'|ezurl}>

<div class="a4-card">
    <div class="a4-form">
        <div class="a4-field">
            <label for="package-file">{'Package file'|i18n('design/admin/package')}</label>
            <input type="hidden" name="MAX_FILE_SIZE" value="{if $limits}{$limits.max_archive_size}{else}32000000{/if}" />
            <input class="a4-package-file" id="package-file" name="PackageBinaryFile" type="file" accept=".ezpkg,.tgz,.gz,application/gzip,application/x-gzip" aria-describedby="package-file-help" />
            <span class="a4-help" id="package-file-help">{if $limits}{'An .ezpkg, .tar.gz or .tgz archive of at most %size. The server accepts uploads of at most %server.'|i18n( 'design/admin/package',, hash( '%size', $limits.max_archive_size|si( byte ), '%server', $limits.upload_max_filesize ) )|wash}{else}{'Select the file containing the package then click the upload button'|i18n('design/admin/package')}{/if}</span>
        </div>
    </div>
</div>

<div class="a4-card">
    <h2 class="a4-h2">{'What is checked first'|i18n('design/admin/package')}</h2>
    <ol class="a4-package-steps">
        <li>{'The file is a gzip compressed tar archive with one of the allowed names.'|i18n('design/admin/package')}</li>
        <li>{if $limits}{'It has at most %entries entries that unpack to at most %size.'|i18n( 'design/admin/package',, hash( '%entries', $limits.max_entries, '%size', $limits.max_unpacked_size|si( byte ) ) )|wash}{else}{'It is not too large.'|i18n('design/admin/package')}{/if}</li>
        <li>{'Every entry is a plain file or directory inside the package: no "..", no absolute path, no link, no device.'|i18n('design/admin/package')}</li>
        <li>{'It has a well formed package.xml with a valid package name, and no package of that name exists yet: an existing package is never overwritten.'|i18n('design/admin/package')}</li>
    </ol>
    {if $upload_vendor}<p class="a4-help a4-card-body">{"A package whose vendor is %vendor goes into the setup wizard's repository and becomes an installer source."|i18n( 'design/admin/package',, hash( '%vendor', $upload_vendor ) )|wash}</p>{/if}
</div>

<div class="a4-toolbar is-bottom">
    <div class="a4-actions">
        <button class="a4-btn a4-btn-primary" type="submit" name="UploadPackageButton" value="1"><span class="a4-icon a4-bi-upload" aria-hidden="true"></span>{'Import package'|i18n('design/admin/package')}</button>
        <button class="a4-btn" type="submit" name="UploadCancelButton" value="1"><span class="a4-icon a4-bi-upload" aria-hidden="true"></span>{'Cancel'|i18n('design/admin/package')}</button>
    </div>
</div>

</form>

</div></div></div>

</div>
{undef $limits}
