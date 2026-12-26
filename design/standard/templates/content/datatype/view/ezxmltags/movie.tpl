{* Library tag movie (content.ini [movie], data family): A film with director, year, running time, cast, country and age rating, marked up as a schema.org Movie.
   Values come from $customtag, escaped (doc/eng-us/reference/custom-tags/data/movie.md). Override per design. *}
<article class="exp-tag exp-tag-movie exp-tag-data exp-tag-data--record" data-exp-tag="movie"{if $customtag.attr.title|ne( '' )} aria-labelledby="{$customtag.id}"{/if}>
{if $customtag.attr.title|ne( '' )}<h3 class="exp-tag-data__title" id="{$customtag.id}">{$customtag.attr.title}</h3>{/if}
{if or( $customtag.attr.director|ne( '' ), $customtag.attr.year|ne( '' ), $customtag.attr.minutes|ne( '' ), $customtag.attr.cast|ne( '' ), $customtag.attr.country|ne( '' ), $customtag.attr.age_rating|ne( '' ), $customtag.attr.genre|ne( '' ) )}<dl class="exp-tag-data__fields">
{if $customtag.attr.director|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--director"><dt>{'Director'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.director}</dd></div>{/if}
{if $customtag.attr.year|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--year"><dt>{'Year'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.year}</dd></div>{/if}
{if $customtag.attr.minutes|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--minutes"><dt>{'Running time'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.minutes} {'min'|i18n( 'content/customtags' )}</dd></div>{/if}
{if $customtag.attr.cast|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--cast"><dt>{'Starring'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.cast}</dd></div>{/if}
{if $customtag.attr.country|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--country"><dt>{'Country'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.country}</dd></div>{/if}
{if $customtag.attr.age_rating|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--age-rating"><dt>{'Age rating'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.age_rating}</dd></div>{/if}
{if $customtag.attr.genre|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--genre"><dt>{'Genre'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.genre}</dd></div>{/if}
</dl>{/if}
<div class="exp-tag-data__body">{$content}</div>
</article>{$customtag.jsonld}{$customtag.assets}
