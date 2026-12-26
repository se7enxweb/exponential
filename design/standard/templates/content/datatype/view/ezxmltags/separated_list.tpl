{* Library tag separated_list (content.ini [separated_list], family layout): a short list shown on one line with separators, such as "Home · About · Contact".
   Values come from $customtag only, escaped by default. Styles: stylesheets/customtags/layout.css. *}
<div class="exp-tag exp-tag-separated-list exp-tag-separated-list--separator-{$customtag.attr.separator}" data-exp-tag="separated_list">{$content}</div>{$customtag.assets}
