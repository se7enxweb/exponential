{* Library tag pros_cons (content.ini [pros_cons], family layout): advantages and disadvantages side by side.
   Values come from $customtag only, escaped by default. Styles: stylesheets/customtags/layout.css. *}
<section class="exp-tag exp-tag-pros-cons" data-exp-tag="pros_cons"{if $customtag.attr.title|ne( '' )} aria-labelledby="{$customtag.id}"{/if}>{if $customtag.attr.title|ne( '' )}<p class="exp-tag-pros-cons__title" id="{$customtag.id}">{$customtag.attr.title}</p>{/if}<div class="exp-tag-pros-cons__body">{$content}</div></section>{$customtag.assets}
