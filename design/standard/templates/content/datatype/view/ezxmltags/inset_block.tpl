{* Library tag inset_block (content.ini [inset_block], family layout): indents a passage from both sides to set it apart from the surrounding text.
   Values come from $customtag only, escaped by default. Styles: stylesheets/customtags/layout.css. *}
<div class="exp-tag exp-tag-inset-block exp-tag-inset-block--size-{$customtag.attr.size}" data-exp-tag="inset_block">{$content}</div>{$customtag.assets}
