{* The objects of a usage row: links to their main nodes. Variables: objects (id, name, node_id).
   The same file is in design/admin and design/admin4. *}
{if $objects|count}<ul class="a4-setup-inline">{foreach $objects as $o}<li>{if $o.node_id}<a href={concat( 'content/view/full/', $o.node_id )|ezurl}>{$o.name|wash}</a>{else}{$o.name|wash}{/if}{delimiter}, {/delimiter}</li>{/foreach}</ul>{/if}
