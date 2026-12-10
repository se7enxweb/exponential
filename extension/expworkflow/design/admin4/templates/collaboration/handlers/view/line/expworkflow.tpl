{* Copyright CJW Network and Exponential Foundation. All rights reserved. D:add-workflow-runtime/9 *}
{let workflow_name=$item.content.workflow_name}
<p class="{$:item_class}"><a class="{$:item_class}" href={concat( 'collaboration/item/full/', $:item.id )|ezurl}>{$item.title|wash}</a>{if $:workflow_name} <small>({$:workflow_name|wash})</small>{/if}</p>
{/let}
