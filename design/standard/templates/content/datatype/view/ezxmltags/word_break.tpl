{* Library tag word_break (content.ini [word_break], family layout): a place where a long word or address may break onto the next line, with or without a hyphen.
   Values come from $customtag only, escaped by default. Styles: stylesheets/customtags/layout.css. *}
<span class="exp-tag exp-tag-word-break" data-exp-tag="word_break">{if $customtag.value.hyphen}&shy;{else}<wbr />{/if}</span>{$customtag.assets}
