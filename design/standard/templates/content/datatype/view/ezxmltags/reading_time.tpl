{* Library tag reading_time (content.ini [reading_time], family layout): an estimate of how long the text takes to read, counted in the browser.
   Values come from $customtag only, escaped by default. Styles: stylesheets/customtags/layout.css. *}
<p class="exp-tag exp-tag-reading-time" data-exp-tag="reading_time" data-exp-wpm="{$customtag.attr.words_per_minute}" data-exp-format="{'%minutes min read'|i18n( 'design/standard/content/datatype/customtag' )}" hidden></p>{$customtag.assets}
