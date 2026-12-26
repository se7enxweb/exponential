{* Library tag stack (content.ini [stack], family layout): blocks one below the other with an even space between them.
   Values come from $customtag only, escaped by default. Styles: stylesheets/customtags/layout.css. *}
<div class="exp-tag exp-tag-stack exp-tag-stack--gap-{$customtag.attr.gap}" data-exp-tag="stack">{$content}</div>{$customtag.assets}
