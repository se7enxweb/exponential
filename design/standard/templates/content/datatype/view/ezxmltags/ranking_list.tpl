{* Library tag ranking_list (content.ini [ranking_list], data family): An ordered list of entries by rank with their score, such as a top ten or a leaderboard.
   Values come from $customtag, escaped (doc/eng-us/reference/custom-tags/data/ranking_list.md). Override per design. *}
<figure class="exp-tag exp-tag-ranking-list exp-tag-data exp-tag-data--table" data-exp-tag="ranking_list"{if $customtag.attr.title|ne( '' )} aria-labelledby="{$customtag.id}"{/if}>
{if $customtag.attr.title|ne( '' )}<figcaption class="exp-tag-data__title" id="{$customtag.id}">{$customtag.attr.title}</figcaption>{/if}
<ol class="exp-tag-data__ranking">
{def $r_p=array() $r_l='' $r_v=array()}{foreach $customtag.value.data|explode( ';' ) as $r_row}{if $r_row|trim|ne( '' )}{set $r_p=$r_row|explode( '=' ) $r_l=$r_p[0]|trim $r_v=array()}{if is_set( $r_p[1] )}{foreach $r_p[1]|explode( ',' ) as $r_x}{set $r_v=$r_v|append( $r_x|trim )}{/foreach}{/if}<li><span class="exp-tag-data__rank-name">{$r_l|wash}</span>{if is_set( $r_v[0] )} <span class="exp-tag-data__rank-score">{$r_v[0]|wash}{if $customtag.attr.unit|ne( '' )} {$customtag.attr.unit}{/if}</span>{/if}</li>{/if}{/foreach}{undef $r_p $r_l $r_v}
</ol>
{if $content|trim|ne( '' )}<div class="exp-tag-data__note">{$content}</div>{/if}
</figure>{$customtag.assets}
