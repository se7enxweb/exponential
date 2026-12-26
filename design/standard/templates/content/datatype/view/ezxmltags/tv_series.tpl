{* Library tag tv_series (content.ini [tv_series], data family): A TV series with network, years, seasons and episodes, marked up as a schema.org TVSeries.
   Values come from $customtag, escaped (doc/eng-us/reference/custom-tags/data/tv_series.md). Override per design. *}
<article class="exp-tag exp-tag-tv-series exp-tag-data exp-tag-data--record" data-exp-tag="tv_series"{if $customtag.attr.title|ne( '' )} aria-labelledby="{$customtag.id}"{/if}>
{if $customtag.attr.title|ne( '' )}<h3 class="exp-tag-data__title" id="{$customtag.id}">{$customtag.attr.title}</h3>{/if}
{if or( $customtag.attr.network|ne( '' ), $customtag.attr.first_year|ne( '' ), $customtag.attr.last_year|ne( '' ), $customtag.attr.seasons|ne( '' ), $customtag.attr.episodes|ne( '' ), $customtag.attr.creator|ne( '' ), $customtag.attr.genre|ne( '' ) )}<dl class="exp-tag-data__fields">
{if $customtag.attr.network|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--network"><dt>{'Network or service'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.network}</dd></div>{/if}
{if $customtag.attr.first_year|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--first-year"><dt>{'First aired'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.first_year}</dd></div>{/if}
{if $customtag.attr.last_year|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--last-year"><dt>{'Last aired'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.last_year}</dd></div>{/if}
{if $customtag.attr.seasons|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--seasons"><dt>{'Seasons'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.seasons}</dd></div>{/if}
{if $customtag.attr.episodes|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--episodes"><dt>{'Episodes'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.episodes}</dd></div>{/if}
{if $customtag.attr.creator|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--creator"><dt>{'Created by'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.creator}</dd></div>{/if}
{if $customtag.attr.genre|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--genre"><dt>{'Genre'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.genre}</dd></div>{/if}
</dl>{/if}
<div class="exp-tag-data__body">{$content}</div>
</article>{$customtag.jsonld}{$customtag.assets}
