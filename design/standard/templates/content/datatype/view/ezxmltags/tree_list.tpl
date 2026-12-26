{* Library tag tree_list (content.ini [tree_list], family layout): a nested list drawn as a tree, such as a folder structure or a hierarchy.
   Values come from $customtag only, escaped by default. Styles: stylesheets/customtags/layout.css. *}
<div class="exp-tag exp-tag-tree-list" data-exp-tag="tree_list"{if $customtag.attr.label|ne( '' )} role="group" aria-label="{$customtag.attr.label}"{/if}>{$content}</div>{$customtag.assets}
