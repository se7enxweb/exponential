{* Library tag data_list (content.ini [data_list], data family): Lists records from an external JSON or CSV source as a list of label and value, read on the server from an allowed host.
   Values come from $customtag, escaped (doc/eng-us/reference/custom-tags/data/data_list.md). Override per design. *}
<section class="exp-tag exp-tag-data-list exp-tag-data exp-tag-data--list" data-exp-tag="data_list"{if $customtag.attr.title|ne( '' )} aria-labelledby="{$customtag.id}"{/if}>
{if $customtag.attr.title|ne( '' )}<h3 class="exp-tag-data__title" id="{$customtag.id}">{$customtag.attr.title}</h3>{/if}
{def $rd=fetch( 'customtag', 'data', hash( 'url', $customtag.attr.source, 'format', $customtag.value.format, 'path', $customtag.attr.path, 'limit', $customtag.value.limit ) )}
{if $rd.rows|count}<dl class="exp-tag-data__fields">{foreach $rd.rows as $dl_r}{if is_set( $dl_r[$customtag.attr.label_field] )}<div class="exp-tag-data__field"><dt>{$dl_r[$customtag.attr.label_field]|wash}</dt><dd>{if and( $customtag.attr.value_field|ne( '' ), is_set( $dl_r[$customtag.attr.value_field] ) )}{$dl_r[$customtag.attr.value_field]|wash}{/if}</dd></div>{/if}{/foreach}</dl>{/if}
{if $rd.error|ne( '' )}<p class="exp-tag-data__error">{'The data source could not be read.'|i18n( 'content/customtags' )}</p>{/if}{if $rd.fetched}<p class="exp-tag-data__asof">{'Data as of %date'|i18n( 'content/customtags', , hash( '%date', $rd.fetched|l10n( 'shortdatetime' ) ) )}</p>{/if}{undef $rd}
</section>{$customtag.assets}
