{* Library tag stretch_text (content.ini [stretch_text], family layout): a short phrase that expands into a longer explanation in place when the reader asks for it.
   Values come from $customtag only, escaped by default. Styles: stylesheets/customtags/layout.css. *}
<span class="exp-tag exp-tag-stretch-text" data-exp-tag="stretch_text"><span class="exp-tag-stretch-text__summary">{$customtag.attr.summary}</span> <span class="exp-tag-stretch-text__detail">({$content})</span></span>{$customtag.assets}
