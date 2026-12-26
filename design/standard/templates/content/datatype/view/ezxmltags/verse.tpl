{* Library tag verse (content.ini [verse], family layout): a poem or song lyrics with their line breaks and indents kept.
   Values come from $customtag only, escaped by default. Styles: stylesheets/customtags/layout.css. *}
<figure class="exp-tag exp-tag-verse" data-exp-tag="verse">{if $customtag.attr.title|ne( '' )}<p class="exp-tag-verse__title">{$customtag.attr.title}</p>{/if}<div class="exp-tag-verse__body">{$content}</div>{if $customtag.attr.author|ne( '' )}<figcaption class="exp-tag-verse__author">{$customtag.attr.author}</figcaption>{/if}</figure>{$customtag.assets}
