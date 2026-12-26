{* Library tag data_dictionary (content.ini [data_dictionary], data family): Describes the fields of a dataset or a form: name, type, whether it is required, and what it means.
   Values come from $customtag, escaped (doc/eng-us/reference/custom-tags/data/data_dictionary.md). Override per design. *}
<figure class="exp-tag exp-tag-data-dictionary exp-tag-data exp-tag-data--table" data-exp-tag="data_dictionary"{if $customtag.attr.title|ne( '' )} aria-labelledby="{$customtag.id}"{/if}>
{if $customtag.attr.title|ne( '' )}<figcaption class="exp-tag-data__title" id="{$customtag.id}">{$customtag.attr.title}</figcaption>{/if}
<table class="exp-tag-data__table exp-tag-data__table--text"><thead><tr><th scope="col">{'Field'|i18n( 'content/customtags' )}</th><th scope="col">{'Type'|i18n( 'content/customtags' )}</th><th scope="col">{'Required'|i18n( 'content/customtags' )}</th><th scope="col">{'Description'|i18n( 'content/customtags' )}</th></tr></thead><tbody>
{def $r_p=array() $r_l='' $r_v=array()}{foreach $customtag.value.data|explode( ';' ) as $r_row}{if $r_row|trim|ne( '' )}{set $r_p=$r_row|explode( '=' ) $r_l=$r_p[0]|trim $r_v=array()}{if is_set( $r_p[1] )}{foreach $r_p[1]|explode( ',' ) as $r_x}{set $r_v=$r_v|append( $r_x|trim )}{/foreach}{/if}<tr><th scope="row"><code>{$r_l|wash}</code></th><td>{if is_set( $r_v[0] )}{$r_v[0]|wash}{/if}</td><td>{if and( is_set( $r_v[1] ), $r_v[1]|downcase|eq( 'yes' ) )}{'Yes'|i18n( 'content/customtags' )}{else}{'No'|i18n( 'content/customtags' )}{/if}</td><td>{if is_set( $r_v[2] )}{$r_v[2]|wash}{/if}</td></tr>{/if}{/foreach}{undef $r_p $r_l $r_v}
</tbody></table>
{if $content|trim|ne( '' )}<div class="exp-tag-data__note">{$content}</div>{/if}
</figure>{$customtag.assets}
