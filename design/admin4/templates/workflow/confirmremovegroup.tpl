{* The confirmation of Remove selected on the workflow group list (workflow/grouplist).

   Shown instead of the list when Remove selected is pressed: the groups, the workflows that are removed with them
   (only those in no other group), their triggers and waiting processes, and the workflows that stay in another
   group. Remove posts the same ids again with ConfirmRemoveButton; Cancel is a link back and changes nothing.

   Variables: remove_groups (eZWorkflowGroup objects), remove_overview (group id => what the list's cards show),
   remove_plan (remove: workflow ids, unlink: workflow id => the groups it stays in), module.
   Guide: doc/eng-us/guides/workflows.md *}
{def $removed_triggered = 0
     $removed_waiting = 0}
{foreach $remove_groups as $group}{if is_set( $remove_overview[$group.id] )}{set $removed_waiting = sum( $removed_waiting, $remove_overview[$group.id].removes_waiting )
     $removed_triggered = sum( $removed_triggered, $remove_overview[$group.id].removes_triggered )}{/if}{/foreach}

<div class="context-block a4-workflow-lists a4-page">

<div class="box-header"><div class="box-ml">
<h1 class="context-title">{'Remove workflow groups?'|i18n( 'design/admin/workflow/grouplist' )}</h1>
</div></div>

<div class="box-bc"><div class="box-ml"><div class="box-content">

<form method="post" action={concat( $module.functions.grouplist.uri )|ezurl}>
<section class="a4-card is-bad a4-section" aria-labelledby="wfgroups-confirm-title">
    <h2 class="a4-h2" id="wfgroups-confirm-title">{'What happens'|i18n( 'design/admin/workflow/grouplist' )}</h2>
    <ul class="a4-workflow-consequences">
        <li>{'%count workflows that belong only to these groups are removed, with their events.'|i18n( 'design/admin/workflow/grouplist',, hash( '%count', $remove_plan.remove|count ) )}</li>
        {if $remove_plan.unlink|count}<li>{'%count workflows that also belong to another group stay there.'|i18n( 'design/admin/workflow/grouplist',, hash( '%count', $remove_plan.unlink|count ) )}</li>{/if}
        {if $removed_triggered|gt( 0 )}<li><strong>{'%count of the removed workflows are run by triggers. Those triggers are removed too, so the operations they belong to run without a workflow from then on.'|i18n( 'design/admin/workflow/grouplist',, hash( '%count', $removed_triggered ) )}</strong></li>{/if}
        {if $removed_waiting|gt( 0 )}<li><strong>{'%count processes wait in the removed workflows and could never finish. Cancel them first on the workflow processes page.'|i18n( 'design/admin/workflow/grouplist',, hash( '%count', $removed_waiting ) )}</strong> <a href={'workflow/processlist'|ezurl}>{'Workflow processes'|i18n( 'design/admin/workflow/grouplist' )}</a></li>{/if}
    </ul>

    <ul class="a4-cards">
    {foreach $remove_groups as $group}
        {def $info = first_set( $remove_overview[$group.id], false() )}
        <li class="a4-card">
            <input type="hidden" name="ContentClass_id_checked[]" value="{$group.id}" />
            <div class="a4-card-title">
                <h3 class="a4-h3">{$group.name|wash}</h3>
                <span class="a4-meta">{'ID %id'|i18n( 'design/admin/workflow/grouplist',, hash( '%id', $group.id ) )}</span>
            </div>
            {if and( $info, $info.workflows|count )}
            <div class="a4-table-wrap a4-card-body">
            <table class="a4-table">
            <thead><tr>
                <th scope="col">{'Workflow'|i18n( 'design/admin/workflow/grouplist' )}</th>
                <th scope="col">{'What happens to it'|i18n( 'design/admin/workflow/grouplist' )}</th>
                <th scope="col">{'Runs'|i18n( 'design/admin/workflow/grouplist' )}</th>
            </tr></thead>
            <tbody>
            {foreach $info.workflows as $workflow}
            <tr>
                <td><a href={concat( 'workflow/view/', $workflow.id )|ezurl}>{$workflow.name|wash}</a></td>
                <td>{if is_set( $remove_plan.unlink[$workflow.id] )}<span class="a4-badge is-ok">{'Stays'|i18n( 'design/admin/workflow/grouplist' )}</span> <span class="a4-meta">{'in:'|i18n( 'design/admin/workflow/grouplist' )} {foreach $workflow.other_groups as $other}{$other.name|wash}{delimiter}, {/delimiter}{/foreach}</span>{else}<span class="a4-badge is-bad">{'Removed'|i18n( 'design/admin/workflow/grouplist' )}</span>{/if}</td>
                <td>{if $workflow.triggers|count}{foreach $workflow.triggers as $label}{$label|wash}{delimiter}<br />{/delimiter}{/foreach}{else}<span class="a4-muted">{'No trigger'|i18n( 'design/admin/workflow/grouplist' )}</span>{/if}{if $workflow.waiting|gt( 0 )}<span class="a4-meta">{'%count processes waiting'|i18n( 'design/admin/workflow/grouplist',, hash( '%count', $workflow.waiting ) )}</span>{/if}</td>
            </tr>
            {/foreach}
            </tbody>
            </table>
            </div>
            {else}
            <p class="a4-meta a4-card-body">{'The group is empty: only the group is removed.'|i18n( 'design/admin/workflow/grouplist' )}</p>
            {/if}
        </li>
        {undef $info}
    {/foreach}
    </ul>
</section>

<div class="a4-toolbar is-bottom">
    <div class="a4-actions">
        <input type="hidden" name="DeleteGroupButton" value="1" />
        <button type="submit" class="a4-btn a4-btn-danger" name="ConfirmRemoveButton" value="1"><span class="a4-icon a4-bi-check-lg" aria-hidden="true"></span>{'Remove %count groups'|i18n( 'design/admin/workflow/grouplist',, hash( '%count', $remove_groups|count ) )}</button>
        <a class="a4-btn" href={concat( $module.functions.grouplist.uri )|ezurl}><span class="a4-icon a4-bi-x-lg" aria-hidden="true"></span>{'Cancel'|i18n( 'design/admin/workflow/grouplist' )}</a>
    </div>
    <p class="a4-meta">{'Nothing has been removed yet.'|i18n( 'design/admin/workflow/grouplist' )}</p>
</div>
</form>

</div></div></div>
</div>
{undef $removed_triggered $removed_waiting}
