{* Library tag scroll_reveal (content.ini [scroll_reveal], family layout): fades or slides a block into view as the reader scrolls to it, unless the reader prefers less motion.
   Values come from $customtag only, escaped by default. Styles: stylesheets/customtags/layout.css. *}
<div class="exp-tag exp-tag-scroll-reveal exp-tag-scroll-reveal--effect-{$customtag.attr.effect}" data-exp-tag="scroll_reveal">{$content}</div>{$customtag.assets}
