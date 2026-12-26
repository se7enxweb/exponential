{* Library tag sticky_block (content.ini [sticky_block], family layout): a block that stays in view at the top or bottom while the reader scrolls past its section.
   Values come from $customtag only, escaped by default. Styles: stylesheets/customtags/layout.css. *}
<div class="exp-tag exp-tag-sticky-block exp-tag-sticky-block--position-{$customtag.attr.position}" data-exp-tag="sticky_block">{$content}</div>{$customtag.assets}
