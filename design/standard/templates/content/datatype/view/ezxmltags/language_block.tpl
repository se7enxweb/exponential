{* Library tag language_block (content.ini [language_block], family layout): a passage in another language than the page, with its direction, so it is read out correctly.
   Values come from $customtag only, escaped by default. Styles: stylesheets/customtags/layout.css. *}
<div class="exp-tag exp-tag-language-block exp-tag-language-block--dir-{$customtag.attr.dir}" data-exp-tag="language_block" lang="{$customtag.attr.lang}" dir="{$customtag.attr.dir}">{$content}</div>{$customtag.assets}
