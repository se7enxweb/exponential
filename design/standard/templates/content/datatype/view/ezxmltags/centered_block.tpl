{* Library tag centered_block (content.ini [centered_block], family layout): a narrower block centered in the text column, for a short statement or a call to read on.
   Values come from $customtag only, escaped by default. Styles: stylesheets/customtags/layout.css. *}
<div class="exp-tag exp-tag-centered-block exp-tag-centered-block--width-{$customtag.attr.width}{if $customtag.value.text_center} exp-tag-centered-block--text-center{/if}" data-exp-tag="centered_block">{$content}</div>{$customtag.assets}
