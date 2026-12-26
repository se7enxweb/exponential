{* Library tag grid_cell (content.ini [grid_cell], family layout): a cell of a grid that can span several columns or rows.
   Values come from $customtag only, escaped by default. Styles: stylesheets/customtags/layout.css. *}
<div class="exp-tag exp-tag-grid-cell exp-tag-grid-cell--span-{$customtag.attr.span} exp-tag-grid-cell--row-span-{$customtag.attr.row_span}" data-exp-tag="grid_cell">{$content}</div>{$customtag.assets}
