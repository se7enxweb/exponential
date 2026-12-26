{* Library tag key_value_table (content.ini [key_value_table], data family): A list of properties and their values, such as the specification of a device.
   Values come from $customtag, escaped (doc/eng-us/reference/custom-tags/data/key_value_table.md). Override per design. *}
<section class="exp-tag exp-tag-key-value-table exp-tag-data exp-tag-data--table" data-exp-tag="key_value_table"{if $customtag.attr.title|ne( '' )} aria-labelledby="{$customtag.id}"{/if}>
{if $customtag.attr.title|ne( '' )}<h3 class="exp-tag-data__title" id="{$customtag.id}">{$customtag.attr.title}</h3>{/if}
{def $kv_p=array()}<dl class="exp-tag-data__fields">{foreach $customtag.value.data|explode( ';' ) as $kv_row}{if $kv_row|trim|ne( '' )}{set $kv_p=$kv_row|explode( '=' )}<div class="exp-tag-data__field"><dt>{$kv_p[0]|trim|wash}</dt><dd>{if is_set( $kv_p[1] )}{$kv_p[1]|trim|wash}{/if}</dd></div>{/if}{/foreach}</dl>{undef $kv_p}
{if $content|trim|ne( '' )}<div class="exp-tag-data__note">{$content}</div>{/if}
</section>{$customtag.assets}
