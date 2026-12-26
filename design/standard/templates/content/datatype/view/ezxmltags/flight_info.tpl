{* Library tag flight_info (content.ini [flight_info], data family): A flight with its number, airline, departure and arrival airports and times, and terminal.
   Values come from $customtag, escaped (doc/eng-us/reference/custom-tags/data/flight_info.md). Override per design. *}
<section class="exp-tag exp-tag-flight-info exp-tag-data exp-tag-data--card" data-exp-tag="flight_info" itemscope itemtype="https://schema.org/Flight">
{if or( $customtag.attr.number|ne( '' ), $customtag.attr.airline|ne( '' ), $customtag.attr.from_airport|ne( '' ), $customtag.attr.departs|ne( '' ), $customtag.attr.to_airport|ne( '' ), $customtag.attr.arrives|ne( '' ), $customtag.attr.date|ne( '' ), $customtag.attr.terminal|ne( '' ) )}<dl class="exp-tag-data__fields">
{if $customtag.attr.number|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--number"><dt>{'Flight number'|i18n( 'content/customtags' )}</dt><dd itemprop="flightNumber">{$customtag.attr.number}</dd></div>{/if}
{if $customtag.attr.airline|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--airline"><dt>{'Airline'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.airline}</dd></div>{/if}
{if $customtag.attr.from_airport|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--from-airport"><dt>{'From'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.from_airport}</dd></div>{/if}
{if $customtag.attr.departs|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--departs"><dt>{'Departs'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.departs}</dd></div>{/if}
{if $customtag.attr.to_airport|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--to-airport"><dt>{'To'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.to_airport}</dd></div>{/if}
{if $customtag.attr.arrives|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--arrives"><dt>{'Arrives'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.arrives}</dd></div>{/if}
{if $customtag.attr.date|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--date"><dt>{'Date'|i18n( 'content/customtags' )}</dt><dd><time datetime="{$customtag.attr.date}">{$customtag.value.date.timestamp|l10n( 'shortdate' )}</time></dd></div>{/if}
{if $customtag.attr.terminal|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--terminal"><dt>{'Terminal'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.terminal}</dd></div>{/if}
</dl>{/if}
<div class="exp-tag-data__body">{$content}</div>
</section>{$customtag.assets}
