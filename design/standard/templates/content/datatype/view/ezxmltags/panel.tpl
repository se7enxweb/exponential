{* Library tag panel (content.ini [panel], family layout): a framed box that groups related content.
   Values come from $customtag only, escaped by default. Styles: stylesheets/customtags/layout.css. *}
<div class="exp-tag exp-tag-panel exp-tag-panel--{$customtag.attr.variant}" data-exp-tag="panel">{if $customtag.attr.title|ne( '' )}<p class="exp-tag-panel__title" id="{$customtag.id}">{$customtag.attr.title}</p>{/if}<div class="exp-tag-panel__body">{$content}</div></div>{$customtag.assets}
