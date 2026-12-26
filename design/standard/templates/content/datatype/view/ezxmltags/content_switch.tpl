{* Library tag content_switch (content.ini [content_switch], family layout): lets the reader switch between versions of the same content, such as metric and imperial or beginner and expert.
   Values come from $customtag only, escaped by default. Styles: stylesheets/customtags/layout.css. *}
<div class="exp-tag exp-tag-content-switch" data-exp-tag="content_switch" data-exp-label="{$customtag.attr.label}">{$content}</div>{$customtag.assets}
