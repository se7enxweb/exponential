{* Library tag text_columns (content.ini [text_columns], family layout): flows a long passage over several newspaper-style columns.
   Values come from $customtag only, escaped by default. Styles: stylesheets/customtags/layout.css. *}
<div class="exp-tag exp-tag-text-columns exp-tag-text-columns--count-{$customtag.attr.count}{if $customtag.value.rule} exp-tag-text-columns--rule{/if}" data-exp-tag="text_columns">{$content}</div>{$customtag.assets}
