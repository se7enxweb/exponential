{* Library tag aspect_box (content.ini [aspect_box], family layout): a box that keeps a fixed ratio of width to height, for a picture or a short text.
   Values come from $customtag only, escaped by default. Styles: stylesheets/customtags/layout.css. *}
<div class="exp-tag exp-tag-aspect-box exp-tag-aspect-box--ratio-{$customtag.attr.ratio}" data-exp-tag="aspect_box">{$content}</div>{$customtag.assets}
