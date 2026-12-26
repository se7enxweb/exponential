{* Library tag emoji (content.ini [emoji], family layout): an emoji or symbol with a text alternative that screen readers announce instead of the character.
   Values come from $customtag only, escaped by default. Styles: stylesheets/customtags/layout.css. *}
<span class="exp-tag exp-tag-emoji" data-exp-tag="emoji" role="img" aria-label="{$customtag.attr.label}">{$content}</span>{$customtag.assets}
