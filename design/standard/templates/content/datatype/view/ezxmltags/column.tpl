{* Library tag column (content.ini [column], family layout): one column of a columns layout.
   Values come from $customtag only, escaped by default. Styles: stylesheets/customtags/layout.css. *}
<div class="exp-tag exp-tag-column exp-tag-column--align-{$customtag.attr.alignment}" data-exp-tag="column">{$content}</div>{$customtag.assets}
