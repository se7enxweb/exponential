{* Library tag accordion_item (content.ini [accordion_item], family layout): one collapsible item of an accordion.
   Values come from $customtag only, escaped by default. Styles: stylesheets/customtags/layout.css. *}
<details class="exp-tag exp-tag-accordion-item" data-exp-tag="accordion_item"{if $customtag.value.open} open{/if}><summary class="exp-tag-accordion-item__summary">{$customtag.attr.title}</summary><div class="exp-tag-accordion-item__body">{$content}</div></details>{$customtag.assets}
