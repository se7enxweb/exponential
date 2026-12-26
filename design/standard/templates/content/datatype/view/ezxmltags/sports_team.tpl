{* Library tag sports_team (content.ini [sports_team], data family): A team with its sport, league, home ground, coach and founding year, marked up as a schema.org SportsTeam.
   Values come from $customtag, escaped (doc/eng-us/reference/custom-tags/data/sports_team.md). Override per design. *}
<article class="exp-tag exp-tag-sports-team exp-tag-data exp-tag-data--record" data-exp-tag="sports_team"{if $customtag.attr.title|ne( '' )} aria-labelledby="{$customtag.id}"{/if}>
{if $customtag.attr.title|ne( '' )}<h3 class="exp-tag-data__title" id="{$customtag.id}">{$customtag.attr.title}</h3>{/if}
{if or( $customtag.attr.sport|ne( '' ), $customtag.attr.league|ne( '' ), $customtag.attr.ground|ne( '' ), $customtag.attr.coach|ne( '' ), $customtag.attr.founded|ne( '' ), $customtag.attr.url|ne( '' ) )}<dl class="exp-tag-data__fields">
{if $customtag.attr.sport|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--sport"><dt>{'Sport'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.sport}</dd></div>{/if}
{if $customtag.attr.league|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--league"><dt>{'League'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.league}</dd></div>{/if}
{if $customtag.attr.ground|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--ground"><dt>{'Home ground'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.ground}</dd></div>{/if}
{if $customtag.attr.coach|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--coach"><dt>{'Coach'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.coach}</dd></div>{/if}
{if $customtag.attr.founded|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--founded"><dt>{'Founded'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.founded}</dd></div>{/if}
{if $customtag.attr.url|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--url"><dt>{'Website'|i18n( 'content/customtags' )}</dt><dd><a href="{$customtag.attr.url}" rel="noopener">{$customtag.attr.url}</a></dd></div>{/if}
</dl>{/if}
<div class="exp-tag-data__body">{$content}</div>
</article>{$customtag.jsonld}{$customtag.assets}
