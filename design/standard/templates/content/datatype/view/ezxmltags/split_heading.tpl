{* Library tag split_heading (content.ini [split_heading], family layout): a heading in a narrow column beside its text in a wide one, a common layout for intro sections.
   Values come from $customtag only, escaped by default. Styles: stylesheets/customtags/layout.css. *}
<section class="exp-tag exp-tag-split-heading" data-exp-tag="split_heading" aria-labelledby="{$customtag.id}"><h2 class="exp-tag-split-heading__title" id="{$customtag.id}">{$customtag.attr.title}</h2><div class="exp-tag-split-heading__body">{$content}</div></section>{$customtag.assets}
