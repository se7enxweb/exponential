{* Library tag checklist (content.ini [checklist], family layout): a list of items with a mark for each that is done.
   Values come from $customtag only, escaped by default. Styles: stylesheets/customtags/layout.css. *}
<section class="exp-tag exp-tag-checklist" data-exp-tag="checklist"{if $customtag.attr.title|ne( '' )} aria-labelledby="{$customtag.id}"{/if}>{if $customtag.attr.title|ne( '' )}<p class="exp-tag-checklist__title" id="{$customtag.id}">{$customtag.attr.title}</p>{/if}<ul class="exp-tag-checklist__list">{$content}</ul></section>{$customtag.assets}
