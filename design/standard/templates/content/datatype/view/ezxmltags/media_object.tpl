{* Library tag media_object (content.ini [media_object], family layout): a picture or icon beside a block of text; the first block inside is the media part.
   Values come from $customtag only, escaped by default. Styles: stylesheets/customtags/layout.css. *}
<div class="exp-tag exp-tag-media-object exp-tag-media-object--position-{$customtag.attr.position} exp-tag-media-object--align-{$customtag.attr.alignment}" data-exp-tag="media_object">{$content}</div>{$customtag.assets}
