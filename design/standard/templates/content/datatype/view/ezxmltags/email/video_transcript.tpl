{* video_transcript in e-mail: the poster as a link to the video file. *}
{def $file=fetch( 'customtag', 'media_file', hash( 'node_id', $customtag.value.file ) )}{include uri='design:content/datatype/view/ezxmltags/customtag/media_email_files.tpl' customtag=$customtag content=$content files=array( $file )}{undef $file}
