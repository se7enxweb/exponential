{* Shared base template of the data family: a list of content nodes. Parameters: $customtag, $nodes (an array of
   nodes, empty in a fresh installation or without a database), $layout (list, compact, cards, table or index),
   optional $show_date, $show_intro, $show_author (booleans), $date_field ('published' or 'modified'). Every value
   from the content is printed with |wash. *}
{def $ci_date=false() $ci_intro='' $ci_letter='' $ci_prev=''}
{if is_set( $show_date )|not}{def $show_date=true()}{/if}
{if is_set( $show_intro )|not}{def $show_intro=false()}{/if}
{if is_set( $show_author )|not}{def $show_author=false()}{/if}
{if is_set( $date_field )|not}{def $date_field='published'}{/if}
{if $nodes|count|eq( 0 )}{set $nodes=fetch( 'customtag', 'sample', hash( 'kind', 'nodes' ) )}{/if}
{if $nodes|count|eq( 0 )}
<p class="exp-tag-data__empty">{'Nothing to show yet.'|i18n( 'content/customtags' )}</p>
{elseif $layout|eq( 'table' )}
<table class="exp-tag-data__table"><thead><tr><th scope="col">{'Title'|i18n( 'content/customtags' )}</th>{if $show_author}<th scope="col">{'Author'|i18n( 'content/customtags' )}</th>{/if}{if $show_date}<th scope="col">{'Date'|i18n( 'content/customtags' )}</th>{/if}</tr></thead><tbody>
{foreach $nodes as $ci_n}{set $ci_date=cond( $date_field|eq( 'modified' ), $ci_n.object.modified, $ci_n.object.published )}<tr><th scope="row"><a href={$ci_n.url_alias|ezurl}>{$ci_n.name|wash}</a></th>{if $show_author}<td>{$ci_n.object.owner.name|wash}</td>{/if}{if $show_date}<td><time datetime="{$ci_date|datetime( 'custom', '%Y-%m-%d' )}">{$ci_date|l10n( 'shortdate' )}</time></td>{/if}</tr>
{/foreach}</tbody></table>
{elseif $layout|eq( 'index' )}
<div class="exp-tag-data__index">
{foreach $nodes as $ci_n}{set $ci_letter=$ci_n.name|extract_left( 1 )|upcase}{if $ci_letter|ne( $ci_prev )}{if $ci_prev|ne( '' )}</ul>{/if}<h4 class="exp-tag-data__letter">{$ci_letter|wash}</h4><ul class="exp-tag-data__items">{set $ci_prev=$ci_letter}{/if}<li><a href={$ci_n.url_alias|ezurl}>{$ci_n.name|wash}</a></li>
{/foreach}{if $ci_prev|ne( '' )}</ul>{/if}
</div>
{else}
<ul class="exp-tag-data__items exp-tag-data__items--{$layout|wash}">
{foreach $nodes as $ci_n}{set $ci_date=cond( $date_field|eq( 'modified' ), $ci_n.object.modified, $ci_n.object.published )}<li class="exp-tag-data__item"><a class="exp-tag-data__item-title" href={$ci_n.url_alias|ezurl}>{$ci_n.name|wash}</a>
{if or( $show_date, $show_author )}<span class="exp-tag-data__when">{if $show_author}{$ci_n.object.owner.name|wash}{/if}{if and( $show_author, $show_date )} · {/if}{if $show_date}<time datetime="{$ci_date|datetime( 'custom', '%Y-%m-%d' )}">{$ci_date|l10n( 'shortdate' )}</time>{/if}</span>{/if}
{if and( $show_intro, $layout|ne( 'compact' ) )}{set $ci_intro=''}{if is_set( $ci_n.data_map.intro )}{set $ci_intro=$ci_n.data_map.intro.content.output.output_text}{elseif is_set( $ci_n.data_map.short_description )}{set $ci_intro=$ci_n.data_map.short_description.content.output.output_text}{/if}{if $ci_intro|ne( '' )}<p class="exp-tag-data__item-intro">{$ci_intro|strip_tags|shorten( 200 )|wash}</p>{/if}{/if}</li>
{/foreach}
</ul>
{/if}
{undef $ci_date $ci_intro $ci_letter $ci_prev}
