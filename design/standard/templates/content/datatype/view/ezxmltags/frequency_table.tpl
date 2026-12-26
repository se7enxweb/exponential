{* Library tag frequency_table (content.ini [frequency_table], data family): Lists categories with their counts and computes the share and the cumulative share of each.
   Values come from $customtag, escaped (doc/eng-us/reference/custom-tags/data/frequency_table.md). Override per design. *}
<figure class="exp-tag exp-tag-frequency-table exp-tag-data exp-tag-data--table" data-exp-tag="frequency_table"{if $customtag.attr.title|ne( '' )} aria-labelledby="{$customtag.id}"{/if}>
{if $customtag.attr.title|ne( '' )}<figcaption class="exp-tag-data__title" id="{$customtag.id}">{$customtag.attr.title}</figcaption>{/if}
{def $ft_p=array() $ft_total=0 $ft_run=0 $ft_x=0}
{foreach $customtag.value.data|explode( ';' ) as $ft_row}{set $ft_p=$ft_row|explode( '=' )}{if and( is_set( $ft_p[1] ), $ft_p[1]|trim|is_numeric )}{set $ft_total=sum( $ft_total, $ft_p[1]|trim|float )}{/if}{/foreach}
<table class="exp-tag-data__table"><thead><tr><th scope="col">{'Label'|i18n( 'content/customtags' )}</th><th scope="col">{'Frequency'|i18n( 'content/customtags' )}</th><th scope="col">{'Share'|i18n( 'content/customtags' )}</th><th scope="col">{'Cumulative share'|i18n( 'content/customtags' )}</th></tr></thead><tbody>
{foreach $customtag.value.data|explode( ';' ) as $ft_row}{if $ft_row|trim|ne( '' )}{set $ft_p=$ft_row|explode( '=' ) $ft_x=0}{if and( is_set( $ft_p[1] ), $ft_p[1]|trim|is_numeric )}{set $ft_x=$ft_p[1]|trim|float}{/if}{set $ft_run=sum( $ft_run, $ft_x )}<tr><th scope="row">{$ft_p[0]|trim|wash}</th><td>{$ft_x}</td><td>{if $ft_total|gt( 0 )}{div( round( div( mul( $ft_x, 1000 ), $ft_total ) ), 10 )} %{/if}</td><td>{if $ft_total|gt( 0 )}{div( round( div( mul( $ft_run, 1000 ), $ft_total ) ), 10 )} %{/if}</td></tr>{/if}{/foreach}
</tbody><tfoot><tr><th scope="row">{'Total'|i18n( 'content/customtags' )}</th><td>{$ft_total}</td><td>100 %</td><td></td></tr></tfoot></table>{undef}
{if $content|trim|ne( '' )}<div class="exp-tag-data__note">{$content}</div>{/if}
</figure>{$customtag.assets}
