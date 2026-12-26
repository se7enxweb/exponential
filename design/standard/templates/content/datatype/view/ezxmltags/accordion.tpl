{* Library tag accordion (content.ini [accordion], family layout): a group of collapsible items, optionally with only one open at a time.
   Values come from $customtag only, escaped by default. Styles: stylesheets/customtags/layout.css. *}
<div class="exp-tag exp-tag-accordion" data-exp-tag="accordion"{if $customtag.value.exclusive} data-exp-exclusive="{$customtag.id}"{/if}>{$content}</div>{$customtag.assets}
