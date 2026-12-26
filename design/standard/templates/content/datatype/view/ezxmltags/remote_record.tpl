{* Library tag remote_record (content.ini [remote_record], data family): Shows the fields of one record from an external JSON source, such as the figures of a public registry entry.
   Values come from $customtag, escaped (doc/eng-us/reference/custom-tags/data/remote_record.md). Override per design. *}
<section class="exp-tag exp-tag-remote-record exp-tag-data exp-tag-data--record" data-exp-tag="remote_record"{if $customtag.attr.title|ne( '' )} aria-labelledby="{$customtag.id}"{/if}>
{if $customtag.attr.title|ne( '' )}<h3 class="exp-tag-data__title" id="{$customtag.id}">{$customtag.attr.title}</h3>{/if}
{def $rr_f=$customtag.value.fields|explode( ',' ) $rr_l=$customtag.value.labels|explode( ',' ) $rr_k='' $rd=fetch( 'customtag', 'data', hash( 'url', $customtag.attr.source, 'format', 'json', 'path', $customtag.attr.path, 'limit', 1 ) )}
{if $rd.rows|count}<dl class="exp-tag-data__fields">{foreach $rr_f as $rr_i => $rr_x}{set $rr_k=$rr_x|trim}{if is_set( $rd.rows[0][$rr_k] )}<div class="exp-tag-data__field"><dt>{if and( is_set( $rr_l[$rr_i] ), $rr_l[$rr_i]|trim|ne( '' ) )}{$rr_l[$rr_i]|trim|wash}{else}{$rr_k|wash}{/if}</dt><dd>{$rd.rows[0][$rr_k]|wash}</dd></div>{/if}{/foreach}</dl>{/if}
{if $rd.error|ne( '' )}<p class="exp-tag-data__error">{'The data source could not be read.'|i18n( 'content/customtags' )}</p>{/if}{if $rd.fetched}<p class="exp-tag-data__asof">{'Data as of %date'|i18n( 'content/customtags', , hash( '%date', $rd.fetched|l10n( 'shortdatetime' ) ) )}</p>{/if}{undef $rr_f $rr_l $rr_k $rd}
</section>{$customtag.assets}
