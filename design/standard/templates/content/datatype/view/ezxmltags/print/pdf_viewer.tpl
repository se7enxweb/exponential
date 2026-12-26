{* pdf_viewer in print: the title and the address of the PDF, since a frame cannot be printed. *}
{def $file=fetch( 'customtag', 'media_file', hash( 'node_id', $customtag.value.file ) )}<p class="exp-tag-print" data-exp-tag="pdf_viewer"><strong>{$customtag.attr.title}</strong>{if $file} (PDF: {$file.url|wash}){/if}</p>{undef $file}
