{* Library tag archive_record (content.ini [archive_record], data family): An archival record with its reference code, dates, extent, creator and access conditions, after ISAD(G).
   Values come from $customtag, escaped (doc/eng-us/reference/custom-tags/data/archive_record.md). Override per design. *}
<section class="exp-tag exp-tag-archive-record exp-tag-data exp-tag-data--record" data-exp-tag="archive_record"{if $customtag.attr.title|ne( '' )} aria-labelledby="{$customtag.id}"{/if}>
{if $customtag.attr.title|ne( '' )}<h3 class="exp-tag-data__title" id="{$customtag.id}">{$customtag.attr.title}</h3>{/if}
{if or( $customtag.attr.reference|ne( '' ), $customtag.attr.dates|ne( '' ), $customtag.attr.extent|ne( '' ), $customtag.attr.creator|ne( '' ), $customtag.attr.holder|ne( '' ), $customtag.attr.access|ne( '' ) )}<dl class="exp-tag-data__fields">
{if $customtag.attr.reference|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--reference"><dt>{'Reference code'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.reference}</dd></div>{/if}
{if $customtag.attr.dates|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--dates"><dt>{'Dates'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.dates}</dd></div>{/if}
{if $customtag.attr.extent|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--extent"><dt>{'Extent'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.extent}</dd></div>{/if}
{if $customtag.attr.creator|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--creator"><dt>{'Creator'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.creator}</dd></div>{/if}
{if $customtag.attr.holder|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--holder"><dt>{'Held by'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.holder}</dd></div>{/if}
{if $customtag.attr.access|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--access"><dt>{'Access'|i18n( 'content/customtags' )}</dt><dd>{if $customtag.value.access|eq( 'open' )}{'Open'|i18n( 'content/customtags' )}{/if}{if $customtag.value.access|eq( 'restricted' )}{'Restricted'|i18n( 'content/customtags' )}{/if}{if $customtag.value.access|eq( 'closed' )}{'Closed'|i18n( 'content/customtags' )}{/if}</dd></div>{/if}
</dl>{/if}
<div class="exp-tag-data__body">{$content}</div>
</section>{$customtag.jsonld}{$customtag.assets}
