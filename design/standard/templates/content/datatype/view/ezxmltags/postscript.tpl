{* Library tag postscript (content.ini [postscript], family layout): a postscript after the end of a letter or message.
   Values come from $customtag only, escaped by default. Styles: stylesheets/customtags/layout.css. *}
<div class="exp-tag exp-tag-postscript" data-exp-tag="postscript"><span class="exp-tag-postscript__label">{if $customtag.attr.label|ne( '' )}{$customtag.attr.label}{else}{'P.S.'|i18n( 'design/standard/content/datatype/customtag' )}{/if}</span> <div class="exp-tag-postscript__body">{$content}</div></div>{$customtag.assets}
