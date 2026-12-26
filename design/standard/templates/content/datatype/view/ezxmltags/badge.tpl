{* Library tag badge (content.ini [badge], family layout): a small label such as "New", "Beta" or a count.
   Values come from $customtag only, escaped by default. Styles: stylesheets/customtags/layout.css. *}
<span class="exp-tag exp-tag-badge exp-tag-badge--color-{$customtag.attr.color} exp-tag-badge--{$customtag.attr.variant}" data-exp-tag="badge">{$content}</span>{$customtag.assets}
