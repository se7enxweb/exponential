{* Library tag vehicle_specs (content.ini [vehicle_specs], data family): The specifications of a vehicle: make, model, year, drive, power, consumption, range and seats, marked up as a schema.org Vehicle.
   Values come from $customtag, escaped (doc/eng-us/reference/custom-tags/data/vehicle_specs.md). Override per design. *}
<article class="exp-tag exp-tag-vehicle-specs exp-tag-data exp-tag-data--record" data-exp-tag="vehicle_specs"{if $customtag.attr.title|ne( '' )} aria-labelledby="{$customtag.id}"{/if}>
{if $customtag.attr.title|ne( '' )}<h3 class="exp-tag-data__title" id="{$customtag.id}">{$customtag.attr.title}</h3>{/if}
{if or( $customtag.attr.make|ne( '' ), $customtag.attr.year|ne( '' ), $customtag.attr.fuel|ne( '' ), $customtag.attr.power|ne( '' ), $customtag.attr.consumption|ne( '' ), $customtag.attr.range|ne( '' ), $customtag.attr.seats|ne( '' ) )}<dl class="exp-tag-data__fields">
{if $customtag.attr.make|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--make"><dt>{'Make'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.make}</dd></div>{/if}
{if $customtag.attr.year|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--year"><dt>{'Year'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.year}</dd></div>{/if}
{if $customtag.attr.fuel|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--fuel"><dt>{'Drive'|i18n( 'content/customtags' )}</dt><dd>{if $customtag.value.fuel|eq( 'electric' )}{'Electric'|i18n( 'content/customtags' )}{/if}{if $customtag.value.fuel|eq( 'hybrid' )}{'Hybrid'|i18n( 'content/customtags' )}{/if}{if $customtag.value.fuel|eq( 'petrol' )}{'Petrol'|i18n( 'content/customtags' )}{/if}{if $customtag.value.fuel|eq( 'diesel' )}{'Diesel'|i18n( 'content/customtags' )}{/if}{if $customtag.value.fuel|eq( 'hydrogen' )}{'Hydrogen'|i18n( 'content/customtags' )}{/if}</dd></div>{/if}
{if $customtag.attr.power|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--power"><dt>{'Power'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.power} {'kW'|i18n( 'content/customtags' )}</dd></div>{/if}
{if $customtag.attr.consumption|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--consumption"><dt>{'Consumption'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.consumption}</dd></div>{/if}
{if $customtag.attr.range|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--range"><dt>{'Range'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.range} {'km'|i18n( 'content/customtags' )}</dd></div>{/if}
{if $customtag.attr.seats|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--seats"><dt>{'Seats'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.seats}</dd></div>{/if}
</dl>{/if}
<div class="exp-tag-data__body">{$content}</div>
</article>{$customtag.jsonld}{$customtag.assets}
