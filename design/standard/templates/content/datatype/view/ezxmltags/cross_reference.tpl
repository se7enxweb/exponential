{* Library tag cross_reference (content.ini [cross_reference], family layout): a link to a numbered item elsewhere in the text, such as "see Figure 3".
   Values come from $customtag only, escaped by default. Styles: stylesheets/customtags/layout.css. *}
<a class="exp-tag exp-tag-cross-reference" data-exp-tag="cross_reference" href="#{$customtag.attr.target}">{$content}</a>{$customtag.assets}
