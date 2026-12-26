{* Library tag building_info (content.ini [building_info], data family): The facts of a building: architect, years built, height, floors, style and use, and whether it is listed.
   Values come from $customtag, escaped (doc/eng-us/reference/custom-tags/data/building_info.md). Override per design. *}
<article class="exp-tag exp-tag-building-info exp-tag-data exp-tag-data--record" data-exp-tag="building_info"{if $customtag.attr.title|ne( '' )} aria-labelledby="{$customtag.id}"{/if} itemscope itemtype="https://schema.org/LandmarksOrHistoricalBuildings">
{if $customtag.attr.title|ne( '' )}<h3 class="exp-tag-data__title" id="{$customtag.id}" itemprop="name">{$customtag.attr.title}</h3>{/if}
{if or( $customtag.attr.architect|ne( '' ), $customtag.attr.built|ne( '' ), $customtag.attr.height|ne( '' ), $customtag.attr.floors|ne( '' ), $customtag.attr.style|ne( '' ), $customtag.attr.use|ne( '' ), $customtag.attr.listed|ne( '' ), $customtag.attr.address|ne( '' ) )}<dl class="exp-tag-data__fields">
{if $customtag.attr.architect|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--architect"><dt>{'Architect'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.architect}</dd></div>{/if}
{if $customtag.attr.built|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--built"><dt>{'Built'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.built}</dd></div>{/if}
{if $customtag.attr.height|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--height"><dt>{'Height'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.height} {'m'|i18n( 'content/customtags' )}</dd></div>{/if}
{if $customtag.attr.floors|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--floors"><dt>{'Floors'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.floors}</dd></div>{/if}
{if $customtag.attr.style|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--style"><dt>{'Style'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.style}</dd></div>{/if}
{if $customtag.attr.use|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--use"><dt>{'Use'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.use}</dd></div>{/if}
{if $customtag.attr.listed|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--listed"><dt>{'Listed building'|i18n( 'content/customtags' )}</dt><dd>{if $customtag.value.listed}{'Yes'|i18n( 'content/customtags' )}{else}{'No'|i18n( 'content/customtags' )}{/if}</dd></div>{/if}
{if $customtag.attr.address|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--address"><dt>{'Address'|i18n( 'content/customtags' )}</dt><dd itemprop="address">{$customtag.attr.address}</dd></div>{/if}
</dl>{/if}
<div class="exp-tag-data__body">{$content}</div>
</article>{$customtag.assets}
