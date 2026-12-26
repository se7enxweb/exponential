{* Library tag video_game (content.ini [video_game], data family): A video game with developer, publisher, platforms, year and age rating, marked up as a schema.org VideoGame.
   Values come from $customtag, escaped (doc/eng-us/reference/custom-tags/data/video_game.md). Override per design. *}
<article class="exp-tag exp-tag-video-game exp-tag-data exp-tag-data--record" data-exp-tag="video_game"{if $customtag.attr.title|ne( '' )} aria-labelledby="{$customtag.id}"{/if}>
{if $customtag.attr.title|ne( '' )}<h3 class="exp-tag-data__title" id="{$customtag.id}">{$customtag.attr.title}</h3>{/if}
{if or( $customtag.attr.developer|ne( '' ), $customtag.attr.publisher|ne( '' ), $customtag.attr.platforms|ne( '' ), $customtag.attr.year|ne( '' ), $customtag.attr.age_rating|ne( '' ), $customtag.attr.players|ne( '' ), $customtag.attr.genre|ne( '' ) )}<dl class="exp-tag-data__fields">
{if $customtag.attr.developer|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--developer"><dt>{'Developer'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.developer}</dd></div>{/if}
{if $customtag.attr.publisher|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--publisher"><dt>{'Publisher'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.publisher}</dd></div>{/if}
{if $customtag.attr.platforms|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--platforms"><dt>{'Platforms'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.platforms}</dd></div>{/if}
{if $customtag.attr.year|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--year"><dt>{'Year'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.year}</dd></div>{/if}
{if $customtag.attr.age_rating|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--age-rating"><dt>{'Age rating'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.age_rating}</dd></div>{/if}
{if $customtag.attr.players|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--players"><dt>{'Players'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.players}</dd></div>{/if}
{if $customtag.attr.genre|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--genre"><dt>{'Genre'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.genre}</dd></div>{/if}
</dl>{/if}
<div class="exp-tag-data__body">{$content}</div>
</article>{$customtag.jsonld}{$customtag.assets}
