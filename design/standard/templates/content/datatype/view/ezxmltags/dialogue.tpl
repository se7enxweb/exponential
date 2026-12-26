{* Library tag dialogue (content.ini [dialogue], family layout): a conversation or interview, line by line, with the name of each speaker.
   Values come from $customtag only, escaped by default. Styles: stylesheets/customtags/layout.css. *}
<section class="exp-tag exp-tag-dialogue" data-exp-tag="dialogue"{if $customtag.attr.title|ne( '' )} aria-labelledby="{$customtag.id}"{/if}>{if $customtag.attr.title|ne( '' )}<p class="exp-tag-dialogue__title" id="{$customtag.id}">{$customtag.attr.title}</p>{/if}<div class="exp-tag-dialogue__body">{$content}</div></section>{$customtag.assets}
