{* Library tag numbered_example (content.ini [numbered_example], family layout): an example sentence numbered (1), (2) ... so the text can refer to it, as in linguistics.
   Values come from $customtag only, escaped by default. Styles: stylesheets/customtags/layout.css. *}
<div class="exp-tag exp-tag-numbered-example" data-exp-tag="numbered_example" id="ex-{$customtag.attr.number}"><span class="exp-tag-numbered-example__number">({$customtag.attr.number})</span><div class="exp-tag-numbered-example__body">{$content}</div></div>{$customtag.assets}
