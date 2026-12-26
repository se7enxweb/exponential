{* Library tag responsive_visibility (content.ini [responsive_visibility], family layout): shows a passage only on small or only on large screens.
   Values come from $customtag only, escaped by default. Styles: stylesheets/customtags/layout.css. *}
<div class="exp-tag exp-tag-responsive-visibility exp-tag-responsive-visibility--show-{$customtag.attr.show}" data-exp-tag="responsive_visibility">{$content}</div>{$customtag.assets}
