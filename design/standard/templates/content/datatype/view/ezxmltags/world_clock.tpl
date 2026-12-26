{* Library tag world_clock (content.ini [world_clock], data family): Shows the current time in several places at once, such as the offices of a company.
   Values come from $customtag, escaped (doc/eng-us/reference/custom-tags/data/world_clock.md). Override per design. *}
<figure class="exp-tag exp-tag-world-clock exp-tag-data exp-tag-data--card" data-exp-tag="world_clock"{if $customtag.attr.title|ne( '' )} aria-labelledby="{$customtag.id}"{/if}>
{if $customtag.attr.title|ne( '' )}<figcaption class="exp-tag-data__title" id="{$customtag.id}">{$customtag.attr.title}</figcaption>{/if}
<dl class="exp-tag-data__grid">{def $r_p=array() $r_l='' $r_v=array()}{foreach $customtag.value.data|explode( ';' ) as $r_row}{if $r_row|trim|ne( '' )}{set $r_p=$r_row|explode( '=' ) $r_l=$r_p[0]|trim $r_v=array()}{if is_set( $r_p[1] )}{foreach $r_p[1]|explode( ',' ) as $r_x}{set $r_v=$r_v|append( $r_x|trim )}{/foreach}{/if}<div><dt class="exp-tag-data__caption">{$r_l|wash}</dt><dd class="exp-tag-data__figure" data-exp-zone="{if is_set( $r_v[0] )}{$r_v[0]|wash}{/if}">{if is_set( $r_v[0] )}{$r_v[0]|wash}{/if}</dd></div>{/if}{/foreach}{undef $r_p $r_l $r_v}</dl>
</figure>{$customtag.assets}
