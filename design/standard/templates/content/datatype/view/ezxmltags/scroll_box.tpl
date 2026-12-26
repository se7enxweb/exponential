{* Library tag scroll_box (content.ini [scroll_box], family layout): a box of limited height whose content scrolls, for long lists or legal text.
   Values come from $customtag only, escaped by default. Styles: stylesheets/customtags/layout.css. *}
<div class="exp-tag exp-tag-scroll-box exp-tag-scroll-box--height-{$customtag.attr.height}" data-exp-tag="scroll_box" role="region" tabindex="0" aria-label="{$customtag.attr.label}">{$content}</div>{$customtag.assets}
