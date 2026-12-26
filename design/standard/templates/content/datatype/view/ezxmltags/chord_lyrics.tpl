{* Library tag chord_lyrics (content.ini [chord_lyrics], family layout): song lyrics with chord names above the words, kept in their columns.
   Values come from $customtag only, escaped by default. Styles: stylesheets/customtags/layout.css. *}
<figure class="exp-tag exp-tag-chord-lyrics" data-exp-tag="chord_lyrics">{if $customtag.attr.title|ne( '' )}<figcaption class="exp-tag-chord-lyrics__title">{$customtag.attr.title}</figcaption>{/if}<pre class="exp-tag-chord-lyrics__pre">{$content}</pre></figure>{$customtag.assets}
