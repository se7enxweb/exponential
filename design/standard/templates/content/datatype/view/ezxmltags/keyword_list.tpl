{* Library tag keyword_list (content.ini [keyword_list], family layout): the keywords of a paper or article, shown as a short labelled line.
   Values come from $customtag only, escaped by default. Styles: stylesheets/customtags/layout.css. *}
<p class="exp-tag exp-tag-keyword-list" data-exp-tag="keyword_list"><strong class="exp-tag-keyword-list__title">{if $customtag.attr.title|ne( '' )}{$customtag.attr.title}{else}{'Keywords'|i18n( 'design/standard/content/datatype/customtag' )}{/if}:</strong> {$content}</p>{$customtag.assets}
