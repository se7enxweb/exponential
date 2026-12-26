{* Library tag decision_matrix (content.ini [decision_matrix], data family): Scores options against weighted criteria and shows the weighted total of each option.
   Values come from $customtag, escaped (doc/eng-us/reference/custom-tags/data/decision_matrix.md). Override per design. *}
<figure class="exp-tag exp-tag-decision-matrix exp-tag-data exp-tag-data--table" data-exp-tag="decision_matrix"{if $customtag.attr.title|ne( '' )} aria-labelledby="{$customtag.id}"{/if}>
{if $customtag.attr.title|ne( '' )}<figcaption class="exp-tag-data__title" id="{$customtag.id}">{$customtag.attr.title}</figcaption>{/if}
{def $dm_c=array() $dm_w=array() $dm_p=array() $dm_t=0 $dm_x=0}
{foreach $customtag.value.criteria|explode( ',' ) as $dm_s}{set $dm_p=$dm_s|explode( '=' )}{set $dm_c=$dm_c|append( $dm_p[0]|trim )}{set $dm_x=cond( is_set( $dm_p[1] ), $dm_p[1]|trim, 1 )}{set $dm_w=$dm_w|append( cond( $dm_x|is_numeric, $dm_x|float, 1 ) )}{/foreach}
<table class="exp-tag-data__table"><thead><tr><th scope="col">{'Option'|i18n( 'content/customtags' )}</th>{foreach $dm_c as $dm_i => $dm_name}<th scope="col">{$dm_name|wash} ({'Weight'|i18n( 'content/customtags' )} {$dm_w[$dm_i]})</th>{/foreach}<th scope="col">{'Weighted total'|i18n( 'content/customtags' )}</th></tr></thead><tbody>
{foreach $customtag.value.data|explode( ';' ) as $dm_row}{if $dm_row|trim|ne( '' )}{set $dm_p=$dm_row|explode( '=' ) $dm_t=0}<tr><th scope="row">{$dm_p[0]|trim|wash}</th>{if is_set( $dm_p[1] )}{foreach $dm_p[1]|explode( ',' ) as $dm_i => $dm_s}{set $dm_x=$dm_s|trim}<td>{$dm_x|wash}</td>{if and( $dm_x|is_numeric, is_set( $dm_w[$dm_i] ) )}{set $dm_t=sum( $dm_t, mul( $dm_x|float, $dm_w[$dm_i] ) )}{/if}{/foreach}{/if}<td><strong>{$dm_t}</strong></td></tr>{/if}{/foreach}
</tbody></table>{undef}
{if $content|trim|ne( '' )}<div class="exp-tag-data__note">{$content}</div>{/if}
</figure>{$customtag.assets}
