{* Library tag masonry_grid (content.ini [masonry_grid], family layout): blocks of different heights packed into columns without gaps, like a pinboard.
   Values come from $customtag only, escaped by default. Styles: stylesheets/customtags/layout.css. *}
<div class="exp-tag exp-tag-masonry-grid exp-tag-masonry-grid--columns-{$customtag.attr.columns}" data-exp-tag="masonry_grid">{$content}</div>{$customtag.assets}
