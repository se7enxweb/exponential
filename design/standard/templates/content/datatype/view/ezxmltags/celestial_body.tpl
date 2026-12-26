{* Library tag celestial_body (content.ini [celestial_body], data family): The data of a planet, moon, star or other body: type, mass, radius, distance, orbital period and discovery.
   Values come from $customtag, escaped (doc/eng-us/reference/custom-tags/data/celestial_body.md). Override per design. *}
<section class="exp-tag exp-tag-celestial-body exp-tag-data exp-tag-data--card" data-exp-tag="celestial_body"{if $customtag.attr.title|ne( '' )} aria-labelledby="{$customtag.id}"{/if}>
{if $customtag.attr.title|ne( '' )}<h3 class="exp-tag-data__title" id="{$customtag.id}">{$customtag.attr.title}</h3>{/if}
{if or( $customtag.attr.type|ne( '' ), $customtag.attr.mass|ne( '' ), $customtag.attr.radius|ne( '' ), $customtag.attr.distance|ne( '' ), $customtag.attr.orbit|ne( '' ), $customtag.attr.discovered|ne( '' ) )}<dl class="exp-tag-data__fields">
{if $customtag.attr.type|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--type"><dt>{'Type'|i18n( 'content/customtags' )}</dt><dd>{if $customtag.value.type|eq( 'planet' )}{'Planet'|i18n( 'content/customtags' )}{/if}{if $customtag.value.type|eq( 'dwarf' )}{'Dwarf planet'|i18n( 'content/customtags' )}{/if}{if $customtag.value.type|eq( 'moon' )}{'Moon'|i18n( 'content/customtags' )}{/if}{if $customtag.value.type|eq( 'star' )}{'Star'|i18n( 'content/customtags' )}{/if}{if $customtag.value.type|eq( 'asteroid' )}{'Asteroid'|i18n( 'content/customtags' )}{/if}{if $customtag.value.type|eq( 'comet' )}{'Comet'|i18n( 'content/customtags' )}{/if}{if $customtag.value.type|eq( 'galaxy' )}{'Galaxy'|i18n( 'content/customtags' )}{/if}</dd></div>{/if}
{if $customtag.attr.mass|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--mass"><dt>{'Mass'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.mass}</dd></div>{/if}
{if $customtag.attr.radius|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--radius"><dt>{'Mean radius'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.radius} {'km'|i18n( 'content/customtags' )}</dd></div>{/if}
{if $customtag.attr.distance|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--distance"><dt>{'Distance'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.distance}</dd></div>{/if}
{if $customtag.attr.orbit|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--orbit"><dt>{'Orbital period'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.orbit}</dd></div>{/if}
{if $customtag.attr.discovered|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--discovered"><dt>{'Discovered'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.discovered}</dd></div>{/if}
</dl>{/if}
<div class="exp-tag-data__body">{$content}</div>
</section>{$customtag.assets}
