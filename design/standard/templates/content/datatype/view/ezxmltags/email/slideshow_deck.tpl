{* slideshow_deck in e-mail: the first slide and the number of slides. *}
{def $images=fetch( 'customtag', 'media_images', hash( 'parent_node_id', $customtag.value.folder, 'alias', 'medium', 'limit', $customtag.value.limit ) )}{include uri='design:content/datatype/view/ezxmltags/customtag/media_email_images.tpl' customtag=$customtag content=$content images=$images}{undef $images}
