{* Library tag scroll_row (content.ini [scroll_row], family layout): a row of items that scrolls sideways when it is wider than the page.
   Values come from $customtag only, escaped by default. Styles: stylesheets/customtags/layout.css. *}
<div class="exp-tag exp-tag-scroll-row{if $customtag.value.snap} exp-tag-scroll-row--snap{/if}" data-exp-tag="scroll_row" role="region" tabindex="0" aria-label="{$customtag.attr.label}">{$content}</div>{$customtag.assets}
