{* Library tag full_bleed (content.ini [full_bleed], family layout): a band that runs across the full width of the window, outside the text column.
   Values come from $customtag only, escaped by default. Styles: stylesheets/customtags/layout.css. *}
<div class="exp-tag exp-tag-full-bleed exp-tag-full-bleed--background-{$customtag.attr.background}" data-exp-tag="full_bleed"><div class="exp-tag-full-bleed__inner">{$content}</div></div>{$customtag.assets}
