{* Library tag float_box (content.ini [float_box], family layout): a box beside which the following text flows, on the left or the right.
   Values come from $customtag only, escaped by default. Styles: stylesheets/customtags/layout.css. *}
<div class="exp-tag exp-tag-float-box exp-tag-float-box--side-{$customtag.attr.side} exp-tag-float-box--width-{$customtag.attr.width}" data-exp-tag="float_box">{$content}</div>{$customtag.assets}
