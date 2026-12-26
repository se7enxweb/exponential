{* Library tag tabs (content.ini [tabs], family layout): panels of content of which the reader sees one at a time, chosen by tabs.
   Values come from $customtag only, escaped by default. Styles: stylesheets/customtags/layout.css. *}
<div class="exp-tag exp-tag-tabs" data-exp-tag="tabs"{if $customtag.attr.label|ne( '' )} aria-label="{$customtag.attr.label}"{/if}>{$content}</div>{$customtag.assets}
