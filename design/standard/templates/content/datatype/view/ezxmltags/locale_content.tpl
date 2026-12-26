{* Library tag locale_content (content.ini [locale_content], family layout): a passage shown only in the siteaccesses of one locale, such as a note for German readers.
   Values come from $customtag only, escaped by default. Styles: stylesheets/customtags/layout.css. *}
{if eq( ezini( 'RegionalSettings', 'Locale' ), $customtag.value.locale )}<div class="exp-tag exp-tag-locale-content" data-exp-tag="locale_content">{$content}</div>{else}<div class="exp-tag exp-tag-locale-content" data-exp-tag="locale_content" hidden></div>{/if}{$customtag.assets}
