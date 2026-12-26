{* Library tag foreign_phrase (content.ini [foreign_phrase], family layout): a word or phrase in another language, so screen readers pronounce it correctly.
   Values come from $customtag only, escaped by default. Styles: stylesheets/customtags/layout.css. *}
<span class="exp-tag exp-tag-foreign-phrase{if $customtag.value.italic} exp-tag-foreign-phrase--italic{/if}" data-exp-tag="foreign_phrase" lang="{$customtag.attr.lang}">{$content}</span>{$customtag.assets}
