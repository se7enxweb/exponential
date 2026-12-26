{* Library tag group_block (content.ini [group_block], family layout): groups several blocks so they move, nest and are styled together, without a visible frame.
   Values come from $customtag only, escaped by default. Styles: stylesheets/customtags/layout.css. *}
<div class="exp-tag exp-tag-group-block" data-exp-tag="group_block"{if $customtag.attr.label|ne( '' )} role="group" aria-label="{$customtag.attr.label}"{/if}>{$content}</div>{$customtag.assets}
