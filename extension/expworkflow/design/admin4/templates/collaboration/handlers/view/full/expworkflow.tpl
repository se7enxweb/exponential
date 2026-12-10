{* Copyright CJW Network and Exponential Foundation. All rights reserved.
   The workflow task item (admin4): state, and the transitions of the stage the viewing user may fire, each with the
   comment field it asks for, and a comment form without a transition. Variables: collab_item, notice. No inline script or style (CSP). D:add-workflow-runtime/9, D:fix-workflow-browser-findings/4 *}
{def $row = fetch( 'collaboration', 'inbox_row', hash( 'item_id', $collab_item.id ) )
     $content_version = fetch( 'content', 'version', hash( 'object_id', $collab_item.content.content_object_id, 'version_id', $collab_item.content.content_object_version ) )
     $transitions = $collab_item.content.transitions
     $message_list = fetch( 'collaboration', 'message_list', hash( 'item_id', $collab_item.id, 'limit', 200, 'offset', 0 ) )}

<div class="a4-page" id="exp-collab">

    <div class="a4-collaboration-head">
        <div>
            <p class="a4-collaboration-crumb"><a href={'collaboration/view/summary'|ezurl}>{'Collaboration'|i18n( 'design/admin/collaboration/inbox' )}</a> / {$row.type_name|wash}</p>
            <h1>{$row.title|wash}</h1>
        </div>
        <span class="a4-badge {$row.state|wash}">{if $collab_item.content.workflow_name}{$collab_item.content.workflow_name|wash} / {/if}{$collab_item.content.stage_name|wash}</span>
    </div>

    {include uri='design:collaboration/parts/notice.tpl' notice=first_set( $notice, false() )}

    <div class="a4-card">
        <h2 class="a4-h2">{'Workflow task'|i18n( 'extension/expworkflow' )}</h2>
{if $transitions|count|gt( 0 )}
    {foreach $transitions as $t}
        <form class="a4-collaboration-compose" method="post" action={'collaboration/action/'|ezurl}>
            <input type="hidden" name="CollaborationActionCustom" value="custom" />
            <input type="hidden" name="CollaborationTypeIdentifier" value="expworkflow" />
            <input type="hidden" name="CollaborationItemID" value="{$collab_item.id}" />
            <input type="hidden" name="Collaboration_TransitionID" value="{$t.id|wash}" />
            <input type="hidden" name="Collaboration_SeenModified" value="{$collab_item.content.modified|int}" />
        {if ne( $t.comment, 'none' )}
            <label for="exp-wf-comment-{$t.id|wash}">{cond( eq( $t.comment, 'required' ), 'Comment (required)'|i18n( 'extension/expworkflow' ), 'Comment (optional)'|i18n( 'extension/expworkflow' ) )}</label>
            <textarea id="exp-wf-comment-{$t.id|wash}" name="Collaboration_Comment" rows="3"></textarea>
        {/if}
            <div class="a4-actions">
                <input class="a4-btn a4-btn-primary" type="submit" name="CollaborationAction_Fire" value="{$t.label|wash}{if is_set( $t.needed )} ({$t.votes|int}/{$t.needed|int}{if $t.ownVote} &#10003;{/if}){/if}"{if and( is_set( $t.ownVote ), $t.ownVote )} disabled="disabled" title="{'You have already voted for this transition.'|i18n( 'extension/expworkflow/error' )|wash}"{/if} />
            </div>
        </form>
    {/foreach}
{elseif eq( $collab_item.content.outcome, '' )}
        <p class="a4-help">{'You have no action on this task.'|i18n( 'extension/expworkflow' )}</p>
{else}
        <p class="a4-help">{'This task is closed.'|i18n( 'extension/expworkflow' )}</p>
{/if}
{if $collab_item.content.can_comment}
        <form class="a4-collaboration-compose expwf-task-comment" method="post" action={'collaboration/action/'|ezurl}>
            <input type="hidden" name="CollaborationActionCustom" value="custom" />
            <input type="hidden" name="CollaborationTypeIdentifier" value="expworkflow" />
            <input type="hidden" name="CollaborationItemID" value="{$collab_item.id}" />
            <label for="exp-wf-task-comment">{'Comment'|i18n( 'extension/expworkflow/editor' )}</label>
            <textarea id="exp-wf-task-comment" name="Collaboration_Comment" rows="3"></textarea>
            <div class="a4-actions"><input class="a4-btn" type="submit" name="CollaborationAction_Comment" value="{'Add comment'|i18n( 'extension/expworkflow/editor' )}" /></div>
        </form>
{/if}
    </div>

{if $content_version|null()|not()}
    <div class="a4-card">
        <h2 class="a4-h2">{'Content'|i18n( 'extension/expworkflow' )}</h2>
        <p>{$content_version.contentobject.name|wash}
            {if $content_version.contentobject.main_node_id} - <a href={concat( 'content/view/full/', $content_version.contentobject.main_node_id )|ezurl}>{'Open the content'|i18n( 'design/admin/collaboration/inbox' )}</a>{/if}</p>
    {if $collab_item.content.reviewer_edit}
        <form class="a4-collaboration-compose" method="post" action={concat( 'expworkflow/revieweredit/', $collab_item.content.instance_uuid )|ezurl}>
            <div class="a4-actions"><input class="a4-btn" type="submit" name="ReviewerEditButton" value="{'Edit this version'|i18n( 'extension/expworkflow/editor' )}" /></div>
        </form>
    {/if}
    </div>
{/if}

    <div class="a4-card">
        <h2 class="a4-h2" id="messages">{'Messages'|i18n( 'design/admin/collaboration/handler/view/full/ezapprove' )} <small>({$message_list|count})</small></h2>
{if $message_list|count|gt( 0 )}
        <ul class="a4-collaboration-thread">
    {foreach $message_list as $link}
        {collaboration_simple_message_view view=element sequence='' is_read=false() item_link=$link collaboration_message=$link.simple_message}
    {/foreach}
        </ul>
{else}
        <p class="a4-help">{'There are no messages yet.'|i18n( 'design/admin/collaboration/inbox' )}</p>
{/if}
    </div>

</div>
