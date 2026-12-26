{* Library tag grid (content.ini [grid], family layout): a responsive grid that fits as many cells in a row as the width allows.
   Values come from $customtag only, escaped by default. Styles: stylesheets/customtags/layout.css. *}
<div class="exp-tag exp-tag-grid exp-tag-grid--min-width-{$customtag.attr.min_width} exp-tag-grid--gap-{$customtag.attr.gap}" data-exp-tag="grid">{$content}</div>{$customtag.assets}
