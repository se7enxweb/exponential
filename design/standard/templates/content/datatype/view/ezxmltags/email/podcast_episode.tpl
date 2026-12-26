{* podcast_episode in e-mail: a link to the episode file and the show notes. *}
{def $file=fetch( 'customtag', 'media_file', hash( 'node_id', $customtag.value.file ) )}{include uri='design:content/datatype/view/ezxmltags/customtag/media_email_files.tpl' customtag=$customtag content=$content files=array( $file )}{undef $file}
