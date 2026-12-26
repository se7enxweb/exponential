{* Library tag date_calendar (content.ini [date_calendar], data family): A calendar of one month with marked days, such as opening days, deadlines or school holidays.
   Values come from $customtag, escaped (doc/eng-us/reference/custom-tags/data/date_calendar.md). Override per design. *}
<figure class="exp-tag exp-tag-date-calendar exp-tag-data exp-tag-data--table" data-exp-tag="date_calendar">
{def $mc_t=$customtag.value.month.timestamp $mc_m=$mc_t|datetime( 'custom', '%n' ) $mc_y=$mc_t|datetime( 'custom', '%Y' ) $mc_first=makedate( $mc_m, 1, $mc_y ) $mc_len=$mc_first|datetime( 'custom', '%t' ) $mc_wd=$mc_first|datetime( 'custom', '%w' ) $mc_marks=array() $mc_d=0 $mc_day=0}
{foreach $customtag.value.days|explode( ',' ) as $mc_s}{if $mc_s|trim|is_numeric}{set $mc_marks=$mc_marks|append( $mc_s|trim|int )}{/if}{/foreach}
{if $customtag.value.first_day|eq( 'monday' )}{set $mc_wd=mod( sum( $mc_wd, 6 ), 7 )}{/if}
<figcaption class="exp-tag-data__title" id="{$customtag.id}">{$mc_first|datetime( 'custom', '%F %Y' )}</figcaption>
<table class="exp-tag-data__table exp-tag-data__calendar"><thead><tr>{for 0 to 6 as $mc_i}{set $mc_day=makedate( 1, cond( $customtag.value.first_day|eq( 'monday' ), sum( 5, $mc_i ), sum( 4, $mc_i ) ), 2026 )}<th scope="col"><abbr title="{$mc_day|datetime( 'custom', '%l' )}">{$mc_day|datetime( 'custom', '%D' )}</abbr></th>{/for}</tr></thead><tbody>
{for 0 to 5 as $mc_w}{if mul( $mc_w, 7 )|lt( sum( $mc_len, $mc_wd ) )}<tr>{for 0 to 6 as $mc_i}{set $mc_d=sub( sum( mul( $mc_w, 7 ), $mc_i, 1 ), $mc_wd )}{if and( $mc_d|ge( 1 ), $mc_d|le( $mc_len ) )}<td{if $mc_marks|contains( $mc_d )} class="exp-tag-data__mark"{/if}>{$mc_d}{if $mc_marks|contains( $mc_d )}<span class="exp-tag-data__sr"> ({$customtag.attr.legend})</span>{/if}</td>{else}<td></td>{/if}{/for}</tr>{/if}{/for}
</tbody></table>
{if $customtag.attr.legend|ne( '' )}<p class="exp-tag-data__note"><span class="exp-tag-data__badge">&#9679;</span> {$customtag.attr.legend}</p>{/if}{undef}
</figure>{$customtag.assets}
