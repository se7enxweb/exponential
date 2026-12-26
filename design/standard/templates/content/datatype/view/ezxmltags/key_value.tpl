{* Library tag key_value (content.ini [key_value], family layout): a short pair of a label and its value inside the text, such as "Status: open".
   Values come from $customtag only, escaped by default. Styles: stylesheets/customtags/layout.css. *}
<span class="exp-tag exp-tag-key-value" data-exp-tag="key_value"><span class="exp-tag-key-value__label">{$customtag.attr.label}:</span> {$content}</span>{$customtag.assets}
