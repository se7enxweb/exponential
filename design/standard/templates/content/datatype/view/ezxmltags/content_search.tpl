{* Library tag content_search (content.ini [content_search], data family): A search field that searches only one section of the site, such as the help pages or a product catalogue.
   Values come from $customtag, escaped (doc/eng-us/reference/custom-tags/data/content_search.md). Override per design. *}
<search class="exp-tag exp-tag-content-search exp-tag-data exp-tag-data--form" data-exp-tag="content_search"{if $customtag.attr.title|ne( '' )} aria-labelledby="{$customtag.id}"{/if}>
{if $customtag.attr.title|ne( '' )}<h3 class="exp-tag-data__title" id="{$customtag.id}">{$customtag.attr.title}</h3>{/if}
<form class="exp-tag-data__search" method="get" action={'/content/search'|ezurl}>
<label for="{$customtag.id}-q">{'Search in this section'|i18n( 'content/customtags' )}</label>
<input type="search" id="{$customtag.id}-q" name="SearchText"{if $customtag.attr.placeholder|ne( '' )} placeholder="{$customtag.attr.placeholder}"{/if}>
{if and( $customtag.value.node, fetch( 'customtag', 'content_available' ) )}<input type="hidden" name="SubTreeArray[]" value="{$customtag.value.node}">{/if}
<button type="submit">{'Search'|i18n( 'content/customtags' )}</button>
</form>
</search>{$customtag.assets}
