{* Library tag athlete_profile (content.ini [athlete_profile], data family): The key facts of an athlete: sport, team, position, nationality, height and major achievements.
   Values come from $customtag, escaped (doc/eng-us/reference/custom-tags/data/athlete_profile.md). Override per design. *}
<article class="exp-tag exp-tag-athlete-profile exp-tag-data exp-tag-data--card" data-exp-tag="athlete_profile"{if $customtag.attr.title|ne( '' )} aria-labelledby="{$customtag.id}"{/if} itemscope itemtype="https://schema.org/Person">
{if $customtag.attr.title|ne( '' )}<h3 class="exp-tag-data__title" id="{$customtag.id}" itemprop="name">{$customtag.attr.title}</h3>{/if}
{if or( $customtag.attr.sport|ne( '' ), $customtag.attr.team|ne( '' ), $customtag.attr.position|ne( '' ), $customtag.attr.nationality|ne( '' ), $customtag.attr.height|ne( '' ), $customtag.attr.achievements|ne( '' ) )}<dl class="exp-tag-data__fields">
{if $customtag.attr.sport|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--sport"><dt>{'Sport'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.sport}</dd></div>{/if}
{if $customtag.attr.team|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--team"><dt>{'Team'|i18n( 'content/customtags' )}</dt><dd itemprop="memberOf">{$customtag.attr.team}</dd></div>{/if}
{if $customtag.attr.position|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--position"><dt>{'Position'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.position}</dd></div>{/if}
{if $customtag.attr.nationality|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--nationality"><dt>{'Nationality'|i18n( 'content/customtags' )}</dt><dd itemprop="nationality">{$customtag.attr.nationality}</dd></div>{/if}
{if $customtag.attr.height|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--height"><dt>{'Height'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.height} {'cm'|i18n( 'content/customtags' )}</dd></div>{/if}
{if $customtag.attr.achievements|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--achievements"><dt>{'Achievements'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.achievements}</dd></div>{/if}
</dl>{/if}
<div class="exp-tag-data__body">{$content}</div>
</article>{$customtag.assets}
