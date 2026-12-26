{* Library tag tooltip (content.ini [tooltip], family layout): a word or phrase with a short explanation that opens when the reader activates it.
   Values come from $customtag only, escaped by default. Styles: stylesheets/customtags/layout.css. *}
<span class="exp-tag exp-tag-tooltip" data-exp-tag="tooltip"><button type="button" class="exp-tag-tooltip__trigger" popovertarget="{$customtag.id}">{$content}</button><span class="exp-tag-tooltip__tip" id="{$customtag.id}" popover>{$customtag.attr.tip}</span></span>{$customtag.assets}
