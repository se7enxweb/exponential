{* Library tag cli_command (content.ini [cli_command], data family): Documents one command of a command-line tool: what to type, its options and what each does.
   Values come from $customtag, escaped (doc/eng-us/reference/custom-tags/data/cli_command.md). Override per design. *}
<figure class="exp-tag exp-tag-cli-command exp-tag-data exp-tag-data--record" data-exp-tag="cli_command">
<figcaption class="exp-tag-data__title" id="{$customtag.id}"><code>{$customtag.attr.command}</code></figcaption>
{if $customtag.attr.synopsis|ne( '' )}<pre class="exp-tag-data__body"><code>{$customtag.attr.synopsis}</code></pre>{/if}
{if $customtag.value.data|trim|ne( '' )}<table class="exp-tag-data__table"><thead><tr><th scope="col">{'Option'|i18n( 'content/customtags' )}</th><th scope="col">{'Description'|i18n( 'content/customtags' )}</th></tr></thead><tbody>{def $r_p=array() $r_l='' $r_v=array()}{foreach $customtag.value.data|explode( ';' ) as $r_row}{if $r_row|trim|ne( '' )}{set $r_p=$r_row|explode( '=' ) $r_l=$r_p[0]|trim $r_v=array()}{if is_set( $r_p[1] )}{foreach $r_p[1]|explode( ',' ) as $r_x}{set $r_v=$r_v|append( $r_x|trim )}{/foreach}{/if}<tr><th scope="row"><code>{$r_l|wash}</code></th><td>{$r_v|implode( ', ' )|wash}</td></tr>{/if}{/foreach}{undef $r_p $r_l $r_v}</tbody></table>{/if}
</figure>{$customtag.assets}
