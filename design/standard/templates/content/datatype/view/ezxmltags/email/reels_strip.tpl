{* reels_strip in e-mail: each video as a link with its poster. *}
{def $files=fetch( 'customtag', 'media_files', hash( 'parent_node_id', $customtag.value.folder, 'kind', 'video', 'limit', $customtag.value.limit ) )}{include uri='design:content/datatype/view/ezxmltags/customtag/media_email_files.tpl' customtag=$customtag content=$content files=$files}{undef $files}
