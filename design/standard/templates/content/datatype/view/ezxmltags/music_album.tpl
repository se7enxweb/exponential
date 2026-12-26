{* Library tag music_album (content.ini [music_album], data family): A music album with artist, label, release year, tracks and running time, marked up as a schema.org MusicAlbum.
   Values come from $customtag, escaped (doc/eng-us/reference/custom-tags/data/music_album.md). Override per design. *}
<article class="exp-tag exp-tag-music-album exp-tag-data exp-tag-data--record" data-exp-tag="music_album"{if $customtag.attr.title|ne( '' )} aria-labelledby="{$customtag.id}"{/if}>
{if $customtag.attr.title|ne( '' )}<h3 class="exp-tag-data__title" id="{$customtag.id}">{$customtag.attr.title}</h3>{/if}
{if or( $customtag.attr.artist|ne( '' ), $customtag.attr.label|ne( '' ), $customtag.attr.year|ne( '' ), $customtag.attr.tracks|ne( '' ), $customtag.attr.minutes|ne( '' ), $customtag.attr.genre|ne( '' ) )}<dl class="exp-tag-data__fields">
{if $customtag.attr.artist|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--artist"><dt>{'Artist'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.artist}</dd></div>{/if}
{if $customtag.attr.label|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--label"><dt>{'Label'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.label}</dd></div>{/if}
{if $customtag.attr.year|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--year"><dt>{'Year'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.year}</dd></div>{/if}
{if $customtag.attr.tracks|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--tracks"><dt>{'Tracks'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.tracks}</dd></div>{/if}
{if $customtag.attr.minutes|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--minutes"><dt>{'Running time'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.minutes} {'min'|i18n( 'content/customtags' )}</dd></div>{/if}
{if $customtag.attr.genre|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--genre"><dt>{'Genre'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.genre}</dd></div>{/if}
</dl>{/if}
<div class="exp-tag-data__body">{$content}</div>
</article>{$customtag.jsonld}{$customtag.assets}
