{* Library tag text_color (content.ini [text_color], family layout): text in one of the design colors, for emphasis that matches the site.
   Values come from $customtag only, escaped by default. Styles: stylesheets/customtags/layout.css. *}
<span class="exp-tag exp-tag-text-color exp-tag-text-color--color-{$customtag.attr.color}" data-exp-tag="text_color">{$content}</span>{$customtag.assets}
