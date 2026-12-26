{* Library tag series_info (content.ini [series_info], data family): Describes a series of books, films or events: its number of parts, years and the reading order.
   Values come from $customtag, escaped (doc/eng-us/reference/custom-tags/data/series_info.md). Override per design. *}
<article class="exp-tag exp-tag-series-info exp-tag-data exp-tag-data--record" data-exp-tag="series_info"{if $customtag.attr.title|ne( '' )} aria-labelledby="{$customtag.id}"{/if}>
{if $customtag.attr.title|ne( '' )}<h3 class="exp-tag-data__title" id="{$customtag.id}">{$customtag.attr.title}</h3>{/if}
{if or( $customtag.attr.creator|ne( '' ), $customtag.attr.parts|ne( '' ), $customtag.attr.start|ne( '' ), $customtag.attr.end|ne( '' ) )}<dl class="exp-tag-data__fields">
{if $customtag.attr.creator|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--creator"><dt>{'Created by'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.creator}</dd></div>{/if}
{if $customtag.attr.parts|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--parts"><dt>{'Parts'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.parts}</dd></div>{/if}
{if $customtag.attr.start|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--start"><dt>{'From'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.start}</dd></div>{/if}
{if $customtag.attr.end|ne( '' )}<div class="exp-tag-data__field exp-tag-data__field--end"><dt>{'To'|i18n( 'content/customtags' )}</dt><dd>{$customtag.attr.end}</dd></div>{/if}
</dl>{/if}
<div class="exp-tag-data__body">{$content}</div>
</article>{$customtag.jsonld}{$customtag.assets}
