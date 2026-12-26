{* podcast_episode_list in e-mail: a link to each episode. *}
{def $files=fetch( 'customtag', 'media_files', hash( 'parent_node_id', $customtag.value.folder, 'kind', 'audio', 'limit', $customtag.value.limit ) )}{include uri='design:content/datatype/view/ezxmltags/customtag/media_email_files.tpl' customtag=$customtag content=$content files=$files}{undef $files}
