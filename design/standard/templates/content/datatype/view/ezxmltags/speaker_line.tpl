{* Library tag speaker_line (content.ini [speaker_line], family layout): what one speaker says in a dialogue.
   Values come from $customtag only, escaped by default. Styles: stylesheets/customtags/layout.css. *}
<div class="exp-tag exp-tag-speaker-line" data-exp-tag="speaker_line"><p class="exp-tag-speaker-line__speaker">{$customtag.attr.speaker}</p><div class="exp-tag-speaker-line__text">{$content}</div></div>{$customtag.assets}
