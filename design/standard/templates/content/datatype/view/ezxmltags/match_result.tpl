{* Library tag match_result (content.ini [match_result], data family): The result of a match: both teams, the score, date, venue and competition, marked up as a schema.org SportsEvent.
   Values come from $customtag, escaped (doc/eng-us/reference/custom-tags/data/match_result.md). Override per design. *}
<section class="exp-tag exp-tag-match-result exp-tag-data exp-tag-data--card" data-exp-tag="match_result" itemscope itemtype="https://schema.org/SportsEvent">
<p class="exp-tag-data__when">{if $customtag.attr.competition|ne( '' )}{$customtag.attr.competition}{/if}{if $customtag.attr.date|ne( '' )} · <time itemprop="startDate" datetime="{$customtag.attr.date}">{$customtag.value.date.timestamp|l10n( 'shortdate' )}</time>{/if}{if $customtag.attr.venue|ne( '' )} · <span itemprop="location">{$customtag.attr.venue}</span>{/if}</p>
<p class="exp-tag-data__title" id="{$customtag.id}"><span itemprop="homeTeam">{$customtag.attr.home}</span> <span class="exp-tag-data__figure-inline">{$customtag.attr.home_score}&#8239;:&#8239;{$customtag.attr.away_score}</span> <span itemprop="awayTeam">{$customtag.attr.away}</span></p><meta itemprop="name" content="{$customtag.attr.home} &ndash; {$customtag.attr.away}">
<div class="exp-tag-data__body">{$content}</div>
</section>{$customtag.assets}
