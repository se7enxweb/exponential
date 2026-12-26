{* Library tag steps (content.ini [steps], family layout): numbered instructions that the reader follows in order.
   Values come from $customtag only, escaped by default. Styles: stylesheets/customtags/layout.css. *}
<section class="exp-tag exp-tag-steps" data-exp-tag="steps"{if $customtag.attr.title|ne( '' )} aria-labelledby="{$customtag.id}"{/if}>{if $customtag.attr.title|ne( '' )}<p class="exp-tag-steps__title" id="{$customtag.id}">{$customtag.attr.title}</p>{/if}<ol class="exp-tag-steps__list">{$content}</ol></section>{$customtag.assets}{$customtag.jsonld}
