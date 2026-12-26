{* Library tag columns (content.ini [columns], family layout): content side by side in two to six columns that stack on small screens.
   Values come from $customtag only, escaped by default. Styles: stylesheets/customtags/layout.css. *}
<div class="exp-tag exp-tag-columns exp-tag-columns--count-{$customtag.attr.count} exp-tag-columns--ratio-{$customtag.attr.ratio} exp-tag-columns--gap-{$customtag.attr.gap}" data-exp-tag="columns">{$content}</div>{$customtag.assets}
