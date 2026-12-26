{* Library tag music_track (content.ini [music_track], data family): One track of an album or playlist with its number, artist and length.
   Values come from $customtag, escaped (doc/eng-us/reference/custom-tags/data/music_track.md). Override per design. *}
<p class="exp-tag exp-tag-music-track exp-tag-data exp-tag-data--entry" data-exp-tag="music_track" itemprop="track" itemscope itemtype="https://schema.org/MusicRecording">
{if $customtag.attr.number|ne( '' )}<span class="exp-tag-data__when">{$customtag.attr.number}.</span> {/if}<span itemprop="name">{$customtag.attr.title}</span>{if $customtag.attr.artist|ne( '' )} &ndash; <span itemprop="byArtist">{$customtag.attr.artist}</span>{/if}{if $customtag.attr.length|ne( '' )} <span class="exp-tag-data__asof">{$customtag.attr.length}</span>{/if}
</p>{$customtag.assets}
