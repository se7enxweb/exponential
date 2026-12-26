{* Library tag tv_episode (content.ini [tv_episode], data family): One episode of a TV series with its season, number, air date and director, marked up as a schema.org TVEpisode.
   Values come from $customtag, escaped (doc/eng-us/reference/custom-tags/data/tv_episode.md). Override per design. *}
<article class="exp-tag exp-tag-tv-episode exp-tag-data exp-tag-data--record" data-exp-tag="tv_episode"{if $customtag.attr.title|ne( '' )} aria-labelledby="{$customtag.id}"{/if}>
{if $customtag.attr.title|ne( '' )}<h3 class="exp-tag-data__title" id="{$customtag.id}">{$customtag.attr.title}</h3>{/if}
{if or( $customtag.attr.series|ne( '' ), $customtag.attr.season|ne( '' ), $customtag.attr.episode|ne( '' ), $customtag.attr.aired|ne( '' ), $customtag.attr.director|ne( '' ) )}<dl class="exp-tag-data__fields">
{if $customtag.attr.series|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--series"><dt>{'Series'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.series}</dd></div>{/if}
{if $customtag.attr.season|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--season"><dt>{'Season'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.season}</dd></div>{/if}
{if $customtag.attr.episode|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--episode"><dt>{'Episode'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.episode}</dd></div>{/if}
{if $customtag.attr.aired|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--aired"><dt>{'First aired'|i18n( 'content/customtags' )}</dt><dd><time datetime="{$customtag.attr.aired}">{$customtag.value.aired.timestamp|l10n( 'shortdate' )}</time></dd></div>{/if}
{if $customtag.attr.director|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--director"><dt>{'Director'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.director}</dd></div>{/if}
</dl>{/if}
<div class="exp-tag-data__body">{$content}</div>
</article>{$customtag.jsonld}{$customtag.assets}
