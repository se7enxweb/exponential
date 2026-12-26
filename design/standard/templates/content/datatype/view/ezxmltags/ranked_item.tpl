{* Library tag ranked_item (content.ini [ranked_item], family layout): one item of a ranked list, with its own heading.
   Values come from $customtag only, escaped by default. Styles: stylesheets/customtags/layout.css. *}
<li class="exp-tag exp-tag-ranked-item" data-exp-tag="ranked_item"><h3 class="exp-tag-ranked-item__title">{$customtag.attr.title}</h3><div class="exp-tag-ranked-item__body">{$content}</div></li>{$customtag.assets}
