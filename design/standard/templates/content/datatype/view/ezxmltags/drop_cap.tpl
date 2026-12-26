{* Library tag drop_cap (content.ini [drop_cap], family layout): sets the first letter of a passage as a large initial over several lines.
   Values come from $customtag only, escaped by default. Styles: stylesheets/customtags/layout.css. *}
<div class="exp-tag exp-tag-drop-cap exp-tag-drop-cap--lines-{$customtag.attr.lines}" data-exp-tag="drop_cap">{$content}</div>{$customtag.assets}
