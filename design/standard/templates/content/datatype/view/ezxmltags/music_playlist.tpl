{* Library tag music_playlist (content.ini [music_playlist], data family): A list of music tracks in order, such as a radio show or an event set, marked up as a schema.org MusicPlaylist.
   Values come from $customtag, escaped (doc/eng-us/reference/custom-tags/data/music_playlist.md). Override per design. *}
<section class="exp-tag exp-tag-music-playlist exp-tag-data exp-tag-data--entries" data-exp-tag="music_playlist"{if $customtag.attr.title|ne( '' )} aria-labelledby="{$customtag.id}"{/if} itemscope itemtype="https://schema.org/MusicPlaylist">
{if $customtag.attr.title|ne( '' )}<h3 class="exp-tag-data__title" id="{$customtag.id}">{$customtag.attr.title}</h3>{/if}
<div class="exp-tag-data__body">{$content}</div>
</section>{$customtag.assets}
