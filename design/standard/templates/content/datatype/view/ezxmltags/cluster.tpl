{* Library tag cluster (content.ini [cluster], family layout): small items in a row that wrap onto the next line when space runs out.
   Values come from $customtag only, escaped by default. Styles: stylesheets/customtags/layout.css. *}
<div class="exp-tag exp-tag-cluster exp-tag-cluster--justify-{$customtag.attr.justify} exp-tag-cluster--gap-{$customtag.attr.gap}" data-exp-tag="cluster">{$content}</div>{$customtag.assets}
