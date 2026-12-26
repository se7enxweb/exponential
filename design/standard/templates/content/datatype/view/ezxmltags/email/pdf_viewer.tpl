{* pdf_viewer in e-mail: the title as a link to the PDF. *}
{def $file=fetch( 'customtag', 'media_file', hash( 'node_id', $customtag.value.file ) )}<p class="exp-tag-email" data-exp-tag="pdf_viewer">{if $file}<a href="{$file.url|wash}">{$customtag.attr.title} (PDF)</a>{else}<strong>{$customtag.attr.title}</strong>{/if}</p>{undef $file}
