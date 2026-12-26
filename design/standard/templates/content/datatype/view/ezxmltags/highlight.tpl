{* Library tag highlight (content.ini [highlight], family layout): marks a passage as relevant, like a highlighter pen.
   Values come from $customtag only, escaped by default. Styles: stylesheets/customtags/layout.css. *}
<mark class="exp-tag exp-tag-highlight exp-tag-highlight--color-{$customtag.attr.color}" data-exp-tag="highlight">{$content}</mark>{$customtag.assets}
