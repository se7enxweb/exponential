{* Library tag event_series (content.ini [event_series], data family): A recurring series of events with its frequency, period and place; the single dates can be listed inside, marked up as a schema.org EventSeries.
   Values come from $customtag, escaped (doc/eng-us/reference/custom-tags/data/event_series.md). Override per design. *}
<article class="exp-tag exp-tag-event-series exp-tag-data exp-tag-data--record" data-exp-tag="event_series"{if $customtag.attr.title|ne( '' )} aria-labelledby="{$customtag.id}"{/if} itemscope itemtype="https://schema.org/EventSeries">
{if $customtag.attr.title|ne( '' )}<h3 class="exp-tag-data__title" id="{$customtag.id}" itemprop="name">{$customtag.attr.title}</h3>{/if}
{if or( $customtag.attr.frequency|ne( '' ), $customtag.attr.weekday|ne( '' ), $customtag.attr.start|ne( '' ), $customtag.attr.end|ne( '' ), $customtag.attr.location|ne( '' ), $customtag.attr.url|ne( '' ) )}<dl class="exp-tag-data__fields">
{if $customtag.attr.frequency|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--frequency"><dt>{'Frequency'|i18n( 'content/customtags' )}</dt><dd>{if $customtag.value.frequency|eq( 'weekly' )}{'Weekly'|i18n( 'content/customtags' )}{/if}{if $customtag.value.frequency|eq( 'monthly' )}{'Monthly'|i18n( 'content/customtags' )}{/if}{if $customtag.value.frequency|eq( 'yearly' )}{'Yearly'|i18n( 'content/customtags' )}{/if}{if $customtag.value.frequency|eq( 'irregular' )}{'Irregular'|i18n( 'content/customtags' )}{/if}</dd></div>{/if}
{if $customtag.attr.weekday|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--weekday"><dt>{'Day'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.weekday}</dd></div>{/if}
{if $customtag.attr.start|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--start"><dt>{'From'|i18n( 'content/customtags' )}</dt><dd itemprop="startDate"><time datetime="{$customtag.attr.start}">{$customtag.value.start.timestamp|l10n( 'shortdate' )}</time></dd></div>{/if}
{if $customtag.attr.end|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--end"><dt>{'To'|i18n( 'content/customtags' )}</dt><dd itemprop="endDate"><time datetime="{$customtag.attr.end}">{$customtag.value.end.timestamp|l10n( 'shortdate' )}</time></dd></div>{/if}
{if $customtag.attr.location|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--location"><dt>{'Place'|i18n( 'content/customtags' )}</dt><dd itemprop="location">{$customtag.attr.location}</dd></div>{/if}
{if $customtag.attr.url|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--url"><dt>{'Website'|i18n( 'content/customtags' )}</dt><dd itemprop="url"><a href="{$customtag.attr.url}" rel="noopener">{$customtag.attr.url}</a></dd></div>{/if}
</dl>{/if}
<div class="exp-tag-data__body">{$content}</div>
</article>{$customtag.assets}
