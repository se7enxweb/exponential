{* Library tag flashcard (content.ini [flashcard], family layout): a card with a question on the front and the answer on the back, for learning.
   Values come from $customtag only, escaped by default. Styles: stylesheets/customtags/layout.css. *}
<details class="exp-tag exp-tag-flashcard" data-exp-tag="flashcard"><summary class="exp-tag-flashcard__front">{$customtag.attr.front}</summary><div class="exp-tag-flashcard__back">{$content}</div></details>{$customtag.assets}
