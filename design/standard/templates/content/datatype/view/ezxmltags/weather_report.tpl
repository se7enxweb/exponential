{* Library tag weather_report (content.ini [weather_report], data family): Current weather at a place: condition, temperature, wind, humidity and precipitation, as observed at a time.
   Values come from $customtag, escaped (doc/eng-us/reference/custom-tags/data/weather_report.md). Override per design. *}
<section class="exp-tag exp-tag-weather-report exp-tag-data exp-tag-data--record{if $customtag.attr.condition|ne( '' )} exp-tag-weather-report--{$customtag.attr.condition}{/if}" data-exp-tag="weather_report"{if $customtag.attr.title|ne( '' )} aria-labelledby="{$customtag.id}"{/if}>
{if $customtag.attr.title|ne( '' )}<h3 class="exp-tag-data__title" id="{$customtag.id}">{$customtag.attr.title}</h3>{/if}
{if or( $customtag.attr.temperature|ne( '' ), $customtag.attr.wind|ne( '' ), $customtag.attr.humidity|ne( '' ), $customtag.attr.precipitation|ne( '' ), $customtag.attr.observed|ne( '' ) )}<dl class="exp-tag-data__fields">
{if $customtag.attr.temperature|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--temperature"><dt>{'Temperature'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.temperature} {'°C'|i18n( 'content/customtags' )}</dd></div>{/if}
{if $customtag.attr.wind|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--wind"><dt>{'Wind speed'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.wind} {'km/h'|i18n( 'content/customtags' )}</dd></div>{/if}
{if $customtag.attr.humidity|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--humidity"><dt>{'Humidity'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.humidity} {'%'|i18n( 'content/customtags' )}</dd></div>{/if}
{if $customtag.attr.precipitation|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--precipitation"><dt>{'Precipitation'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.precipitation} {'mm'|i18n( 'content/customtags' )}</dd></div>{/if}
{if $customtag.attr.observed|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--observed"><dt>{'Observed on'|i18n( 'content/customtags' )}</dt><dd><time datetime="{$customtag.attr.observed}">{$customtag.value.observed.timestamp|l10n( 'shortdate' )}</time></dd></div>{/if}
</dl>{/if}
<div class="exp-tag-data__body">{$content}</div>
</section>{$customtag.assets}
