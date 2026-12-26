{* Library tag marker_list (content.ini [marker_list], family layout): a bulleted list with a chosen marker, such as check marks, arrows or stars.
   Values come from $customtag only, escaped by default. Styles: stylesheets/customtags/layout.css. *}
<ul class="exp-tag exp-tag-marker-list exp-tag-marker-list--marker-{$customtag.attr.marker} exp-tag-marker-list--color-{$customtag.attr.color}" data-exp-tag="marker_list">{$content}</ul>{$customtag.assets}
