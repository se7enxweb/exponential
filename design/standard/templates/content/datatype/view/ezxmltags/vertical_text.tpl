{* Library tag vertical_text (content.ini [vertical_text], family layout): text set top to bottom, as in traditional Chinese, Japanese or Korean layouts.
   Values come from $customtag only, escaped by default. Styles: stylesheets/customtags/layout.css. *}
<div class="exp-tag exp-tag-vertical-text" data-exp-tag="vertical_text"{if $customtag.attr.lang|ne( '' )} lang="{$customtag.attr.lang}"{/if}>{$content}</div>{$customtag.assets}
