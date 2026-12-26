{* Library tag statistical_observation (content.ini [statistical_observation], data family): One official statistical figure with what was measured, where, when and by whom, marked up as a schema.org Observation.
   Values come from $customtag, escaped (doc/eng-us/reference/custom-tags/data/statistical_observation.md). Override per design. *}
<section class="exp-tag exp-tag-statistical-observation exp-tag-data exp-tag-data--card" data-exp-tag="statistical_observation">
{if or( $customtag.attr.measured|ne( '' ), $customtag.attr.value|ne( '' ), $customtag.attr.unit|ne( '' ), $customtag.attr.area|ne( '' ), $customtag.attr.period|ne( '' ), $customtag.attr.source|ne( '' ) )}<dl class="exp-tag-data__fields">
{if $customtag.attr.measured|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--measured"><dt>{'What was measured'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.measured}</dd></div>{/if}
{if $customtag.attr.value|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--value"><dt>{'Value'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.value}</dd></div>{/if}
{if $customtag.attr.unit|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--unit"><dt>{'Unit'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.unit}</dd></div>{/if}
{if $customtag.attr.area|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--area"><dt>{'Area'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.area}</dd></div>{/if}
{if $customtag.attr.period|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--period"><dt>{'Period'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.period}</dd></div>{/if}
{if $customtag.attr.source|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--source"><dt>{'Source'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.source}</dd></div>{/if}
</dl>{/if}
<div class="exp-tag-data__body">{$content}</div>
</section>{$customtag.jsonld}{$customtag.assets}
