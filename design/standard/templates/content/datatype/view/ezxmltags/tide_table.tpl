{* Library tag tide_table (content.ini [tide_table], data family): High and low water times and heights at a place for one or more days.
   Values come from $customtag, escaped (doc/eng-us/reference/custom-tags/data/tide_table.md). Override per design. *}
<figure class="exp-tag exp-tag-tide-table exp-tag-data exp-tag-data--table" data-exp-tag="tide_table"{if $customtag.attr.title|ne( '' )} aria-labelledby="{$customtag.id}"{/if}>
{if $customtag.attr.title|ne( '' )}<figcaption class="exp-tag-data__title" id="{$customtag.id}">{$customtag.attr.title}</figcaption>{/if}
<table class="exp-tag-data__table"><thead><tr><th scope="col">{'Date'|i18n( 'content/customtags' )}</th><th scope="col">{'Tides'|i18n( 'content/customtags' )}</th></tr></thead><tbody>{def $r_p=array() $r_l='' $r_v=array()}{foreach $customtag.value.data|explode( ';' ) as $r_row}{if $r_row|trim|ne( '' )}{set $r_p=$r_row|explode( '=' ) $r_l=$r_p[0]|trim $r_v=array()}{if is_set( $r_p[1] )}{foreach $r_p[1]|explode( ',' ) as $r_x}{set $r_v=$r_v|append( $r_x|trim )}{/foreach}{/if}<tr><th scope="row"><time datetime="{$r_l|wash}">{$r_l|wash}</time></th><td>{foreach $r_v as $td_i => $td_x}{if $td_i|gt( 0 )}<br>{/if}{$td_x|wash}{/foreach}</td></tr>{/if}{/foreach}{undef $r_p $r_l $r_v}</tbody></table>
{if $content|trim|ne( '' )}<div class="exp-tag-data__note">{$content}</div>{/if}
</figure>{$customtag.assets}
