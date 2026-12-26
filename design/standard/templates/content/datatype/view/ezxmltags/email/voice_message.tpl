{* voice_message in e-mail: who speaks, a link to the file and the transcript. *}
{def $file=fetch( 'customtag', 'media_file', hash( 'node_id', $customtag.value.file ) )}<p><strong>{$customtag.attr.speaker}</strong></p>{include uri='design:content/datatype/view/ezxmltags/customtag/media_email_files.tpl' customtag=$customtag content=$content files=array( $file )}{undef $file}
