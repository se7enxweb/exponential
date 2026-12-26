{* Library tag timetable (content.ini [timetable], data family): A grid of times and days with what happens in each slot, such as classes, shifts or opening slots.
   Values come from $customtag, escaped (doc/eng-us/reference/custom-tags/data/timetable.md). Override per design. *}
<figure class="exp-tag exp-tag-timetable exp-tag-data exp-tag-data--table" data-exp-tag="timetable"{if $customtag.attr.title|ne( '' )} aria-labelledby="{$customtag.id}"{/if}>
{if $customtag.attr.title|ne( '' )}<figcaption class="exp-tag-data__title" id="{$customtag.id}">{$customtag.attr.title}</figcaption>{/if}
<div class="exp-tag-data__scroll"><table class="exp-tag-data__table exp-tag-data__table--text"><thead><tr><th scope="col">{'Time'|i18n( 'content/customtags' )}</th>{foreach $customtag.value.series|explode( ',' ) as $c_h}<th scope="col">{$c_h|trim|wash}</th>{/foreach}</tr></thead><tbody>
{def $r_p=array() $r_l='' $r_v=array()}{foreach $customtag.value.data|explode( ';' ) as $r_row}{if $r_row|trim|ne( '' )}{set $r_p=$r_row|explode( '=' ) $r_l=$r_p[0]|trim $r_v=array()}{if is_set( $r_p[1] )}{foreach $r_p[1]|explode( ',' ) as $r_x}{set $r_v=$r_v|append( $r_x|trim )}{/foreach}{/if}<tr><th scope="row">{$r_l|wash}</th>{foreach $customtag.value.series|explode( ',' ) as $tt_i => $tt_h}<td>{if is_set( $r_v[$tt_i] )}{$r_v[$tt_i]|wash}{/if}</td>{/foreach}</tr>{/if}{/foreach}{undef $r_p $r_l $r_v}
</tbody></table></div>
{if $content|trim|ne( '' )}<div class="exp-tag-data__note">{$content}</div>{/if}
</figure>{$customtag.assets}
