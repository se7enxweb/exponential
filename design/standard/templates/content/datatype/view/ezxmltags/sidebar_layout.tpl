{* Library tag sidebar_layout (content.ini [sidebar_layout], family layout): a narrow side part next to a wide main part; the first block inside is the side part.
   Values come from $customtag only, escaped by default. Styles: stylesheets/customtags/layout.css. *}
<div class="exp-tag exp-tag-sidebar-layout exp-tag-sidebar-layout--side-{$customtag.attr.side} exp-tag-sidebar-layout--side-width-{$customtag.attr.side_width}" data-exp-tag="sidebar_layout">{$content}</div>{$customtag.assets}
