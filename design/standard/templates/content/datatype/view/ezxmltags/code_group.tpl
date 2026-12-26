{* Library tag code_group (content.ini [code_group], family layout): the same example in several languages or variants, shown one at a time by tabs.
   Values come from $customtag only, escaped by default. Styles: stylesheets/customtags/layout.css. *}
<div class="exp-tag exp-tag-code-group" data-exp-tag="code_group"{if $customtag.attr.label|ne( '' )} aria-label="{$customtag.attr.label}"{/if}>{$content}</div>{$customtag.assets}
