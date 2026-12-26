{* Library tag tourist_attraction (content.ini [tourist_attraction], data family): A place to visit with address, opening hours, admission, accessibility and website, marked up as a schema.org TouristAttraction.
   Values come from $customtag, escaped (doc/eng-us/reference/custom-tags/data/tourist_attraction.md). Override per design. *}
<article class="exp-tag exp-tag-tourist-attraction exp-tag-data exp-tag-data--record" data-exp-tag="tourist_attraction"{if $customtag.attr.title|ne( '' )} aria-labelledby="{$customtag.id}"{/if}>
{if $customtag.attr.title|ne( '' )}<h3 class="exp-tag-data__title" id="{$customtag.id}">{$customtag.attr.title}</h3>{/if}
{if or( $customtag.attr.address|ne( '' ), $customtag.attr.hours|ne( '' ), $customtag.attr.admission|ne( '' ), $customtag.attr.accessible|ne( '' ), $customtag.attr.url|ne( '' ) )}<dl class="exp-tag-data__fields">
{if $customtag.attr.address|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--address"><dt>{'Address'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.address}</dd></div>{/if}
{if $customtag.attr.hours|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--hours"><dt>{'Opening hours'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.hours}</dd></div>{/if}
{if $customtag.attr.admission|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--admission"><dt>{'Admission'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.admission}</dd></div>{/if}
{if $customtag.attr.accessible|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--accessible"><dt>{'Wheelchair accessible'|i18n( 'content/customtags' )}</dt><dd>{if $customtag.value.accessible}{'Yes'|i18n( 'content/customtags' )}{else}{'No'|i18n( 'content/customtags' )}{/if}</dd></div>{/if}
{if $customtag.attr.url|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--url"><dt>{'Website'|i18n( 'content/customtags' )}</dt><dd><a href="{$customtag.attr.url}" rel="noopener">{$customtag.attr.url}</a></dd></div>{/if}
</dl>{/if}
<div class="exp-tag-data__body">{$content}</div>
</article>{$customtag.jsonld}{$customtag.assets}
