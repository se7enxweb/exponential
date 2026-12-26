{* Library tag switcher (content.ini [switcher], family layout): equal parts in one row that switch to one column below a chosen width.
   Values come from $customtag only, escaped by default. Styles: stylesheets/customtags/layout.css. *}
<div class="exp-tag exp-tag-switcher exp-tag-switcher--threshold-{$customtag.attr.threshold}" data-exp-tag="switcher">{$content}</div>{$customtag.assets}
