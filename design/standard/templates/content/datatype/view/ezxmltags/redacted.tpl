{* Library tag redacted (content.ini [redacted], family layout): a blacked-out gap that shows where text was withheld.
   Values come from $customtag only, escaped by default. Styles: stylesheets/customtags/layout.css. *}
<span class="exp-tag exp-tag-redacted" data-exp-tag="redacted"><span class="exp-tag-redacted__bar" aria-hidden="true">{for 1 to $customtag.value.length as $i}&#9608;{/for}</span><span class="exp-tag-sr">{'redacted'|i18n( 'design/standard/content/datatype/customtag' )}{if $customtag.attr.reason|ne( '' )} ({$customtag.attr.reason}){/if}</span></span>{$customtag.assets}
