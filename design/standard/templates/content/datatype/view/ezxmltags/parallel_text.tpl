{* Library tag parallel_text (content.ini [parallel_text], family layout): an original and its translation side by side, passage by passage.
   Values come from $customtag only, escaped by default. Styles: stylesheets/customtags/layout.css. *}
<div class="exp-tag exp-tag-parallel-text" data-exp-tag="parallel_text"{if $customtag.attr.label|ne( '' )} role="group" aria-label="{$customtag.attr.label}"{/if}>{$content}</div>{$customtag.assets}
