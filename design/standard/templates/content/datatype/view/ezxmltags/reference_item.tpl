{* Library tag reference_item (content.ini [reference_item], family layout): one source in a reference list, which citations can link to.
   Values come from $customtag only, escaped by default. Styles: stylesheets/customtags/layout.css. *}
<li class="exp-tag exp-tag-reference-item" data-exp-tag="reference_item" id="ref-{$customtag.attr.key}">{$content}{if $customtag.attr.url|ne( '' )} <a class="exp-tag-reference-item__link" href="{$customtag.attr.url}">{$customtag.attr.url}</a>{/if}</li>{$customtag.assets}
