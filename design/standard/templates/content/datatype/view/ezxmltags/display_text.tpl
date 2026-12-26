{* Library tag display_text (content.ini [display_text], family layout): a short statement set in very large type, such as a key message.
   Values come from $customtag only, escaped by default. Styles: stylesheets/customtags/layout.css. *}
<p class="exp-tag exp-tag-display-text exp-tag-display-text--size-{$customtag.attr.size}" data-exp-tag="display_text">{$content}</p>{$customtag.assets}
