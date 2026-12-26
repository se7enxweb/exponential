{* Library tag venue_info (content.ini [venue_info], data family): The facts of a venue: address, capacity, rooms, parking, public transport and accessibility, marked up as a schema.org EventVenue.
   Values come from $customtag, escaped (doc/eng-us/reference/custom-tags/data/venue_info.md). Override per design. *}
<article class="exp-tag exp-tag-venue-info exp-tag-data exp-tag-data--record" data-exp-tag="venue_info"{if $customtag.attr.title|ne( '' )} aria-labelledby="{$customtag.id}"{/if}>
{if $customtag.attr.title|ne( '' )}<h3 class="exp-tag-data__title" id="{$customtag.id}">{$customtag.attr.title}</h3>{/if}
{if or( $customtag.attr.address|ne( '' ), $customtag.attr.capacity|ne( '' ), $customtag.attr.rooms|ne( '' ), $customtag.attr.parking|ne( '' ), $customtag.attr.transit|ne( '' ), $customtag.attr.step_free|ne( '' ), $customtag.attr.url|ne( '' ) )}<dl class="exp-tag-data__fields">
{if $customtag.attr.address|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--address"><dt>{'Address'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.address}</dd></div>{/if}
{if $customtag.attr.capacity|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--capacity"><dt>{'Capacity'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.capacity}</dd></div>{/if}
{if $customtag.attr.rooms|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--rooms"><dt>{'Rooms'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.rooms}</dd></div>{/if}
{if $customtag.attr.parking|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--parking"><dt>{'Parking'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.parking}</dd></div>{/if}
{if $customtag.attr.transit|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--transit"><dt>{'Public transport'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.transit}</dd></div>{/if}
{if $customtag.attr.step_free|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--step-free"><dt>{'Step-free access'|i18n( 'content/customtags' )}</dt><dd>{if $customtag.value.step_free}{'Yes'|i18n( 'content/customtags' )}{else}{'No'|i18n( 'content/customtags' )}{/if}</dd></div>{/if}
{if $customtag.attr.url|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--url"><dt>{'Website'|i18n( 'content/customtags' )}</dt><dd><a href="{$customtag.attr.url}" rel="noopener">{$customtag.attr.url}</a></dd></div>{/if}
</dl>{/if}
<div class="exp-tag-data__body">{$content}</div>
</article>{$customtag.jsonld}{$customtag.assets}
