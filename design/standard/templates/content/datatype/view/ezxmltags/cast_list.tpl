{* Library tag cast_list (content.ini [cast_list], data family): The cast and crew of a production: role or function and the person, such as for a play, film or concert.
   Values come from $customtag, escaped (doc/eng-us/reference/custom-tags/data/cast_list.md). Override per design. *}
<figure class="exp-tag exp-tag-cast-list exp-tag-data exp-tag-data--table" data-exp-tag="cast_list"{if $customtag.attr.title|ne( '' )} aria-labelledby="{$customtag.id}"{/if}>
{if $customtag.attr.title|ne( '' )}<figcaption class="exp-tag-data__title" id="{$customtag.id}">{$customtag.attr.title}</figcaption>{/if}
<table class="exp-tag-data__table"><thead><tr><th scope="col">{'Role'|i18n( 'content/customtags' )}</th><th scope="col">{'Cast'|i18n( 'content/customtags' )}</th></tr></thead><tbody>{def $r_p=array() $r_l='' $r_v=array()}{foreach $customtag.value.data|explode( ';' ) as $r_row}{if $r_row|trim|ne( '' )}{set $r_p=$r_row|explode( '=' ) $r_l=$r_p[0]|trim $r_v=array()}{if is_set( $r_p[1] )}{foreach $r_p[1]|explode( ',' ) as $r_x}{set $r_v=$r_v|append( $r_x|trim )}{/foreach}{/if}<tr><th scope="row">{$r_l|wash}</th><td>{if is_set( $r_v[0] )}{$r_v[0]|wash}{/if}</td></tr>{/if}{/foreach}{undef $r_p $r_l $r_v}</tbody></table>
{if $content|trim|ne( '' )}<div class="exp-tag-data__note">{$content}</div>{/if}
</figure>{$customtag.assets}
