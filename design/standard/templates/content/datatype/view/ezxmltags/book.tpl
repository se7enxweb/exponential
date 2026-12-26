{* Library tag book (content.ini [book], data family): A book with author, publisher, year, ISBN, pages and edition, marked up as a schema.org Book.
   Values come from $customtag, escaped (doc/eng-us/reference/custom-tags/data/book.md). Override per design. *}
<article class="exp-tag exp-tag-book exp-tag-data exp-tag-data--record" data-exp-tag="book"{if $customtag.attr.title|ne( '' )} aria-labelledby="{$customtag.id}"{/if}>
{if $customtag.attr.title|ne( '' )}<h3 class="exp-tag-data__title" id="{$customtag.id}">{$customtag.attr.title}</h3>{/if}
{if or( $customtag.attr.author|ne( '' ), $customtag.attr.publisher|ne( '' ), $customtag.attr.year|ne( '' ), $customtag.attr.isbn|ne( '' ), $customtag.attr.pages|ne( '' ), $customtag.attr.edition|ne( '' ), $customtag.attr.language|ne( '' ), $customtag.attr.genre|ne( '' ) )}<dl class="exp-tag-data__fields">
{if $customtag.attr.author|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--author"><dt>{'Author'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.author}</dd></div>{/if}
{if $customtag.attr.publisher|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--publisher"><dt>{'Publisher'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.publisher}</dd></div>{/if}
{if $customtag.attr.year|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--year"><dt>{'Year'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.year}</dd></div>{/if}
{if $customtag.attr.isbn|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--isbn"><dt>{'ISBN'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.isbn}</dd></div>{/if}
{if $customtag.attr.pages|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--pages"><dt>{'Pages'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.pages}</dd></div>{/if}
{if $customtag.attr.edition|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--edition"><dt>{'Edition'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.edition}</dd></div>{/if}
{if $customtag.attr.language|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--language"><dt>{'Language'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.language}</dd></div>{/if}
{if $customtag.attr.genre|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--genre"><dt>{'Genre'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.genre}</dd></div>{/if}
</dl>{/if}
<div class="exp-tag-data__body">{$content}</div>
</article>{$customtag.jsonld}{$customtag.assets}
