{* The Workflow tab of the content full view (admininterface.ini [AdditionalTab_expworkflow]): drawn only for users
   with expworkflow/transition or expworkflow/start. D:add-workflow-admin-ui/7 *}
{if or( fetch( 'user', 'has_access_to', hash( 'module', 'expworkflow', 'function', 'transition' ) ),
        fetch( 'user', 'has_access_to', hash( 'module', 'expworkflow', 'function', 'start' ) ) )}
{def $wf_tab_title = 'Workflow'|i18n( 'extension/expworkflow/editor' )
     $wf_tab_description = 'Where the versions of this content are in their workflow'|i18n( 'extension/expworkflow/editor' )}
<li id="node-tab-{$tab}" class="{if $last}last{else}middle{/if}{if $node_tab_index|eq( $tab )} selected{/if}">
    {if $tabs_disabled}
        <span class="disabled" title="{'Tab is disabled, enable with toggler to the left of these tabs.'|i18n( 'design/admin/node/view/full' )}">{$wf_tab_title|wash}</span>
    {else}
        <a href={concat( $node_url_alias, '/(tab)/', $tab )|ezurl} title="{$wf_tab_description|wash}">{$wf_tab_title|wash}</a>
    {/if}
</li>
{undef $wf_tab_title $wf_tab_description}
{/if}
