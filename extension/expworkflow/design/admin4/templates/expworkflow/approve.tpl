{* The page of a mail approval link (expWorkflowMailLinkPage). Variables: $answer (status, outcome), $message and $error
   (translated), $page (the confirmation data, or null), $comment (the comment posted before, after a refusal for a
   missing comment), $action (this page's URL), $form_token (the visitor's own ezformtoken field, false without a
   signed-in session). GET shows, the button posts and decides; the URL is the link token, the form has no field of its
   own for it. No script, no style attribute. *}
<main class="expwf-approve">
<h1 class="expwf-approve-title">{'mail_link_title'|i18n( 'extension/expworkflow' )|wash}</h1>
{if $page}
<ul class="expwf-approve-facts">
    <li>{'approval_mail_content'|i18n( 'extension/expworkflow',, hash( '%content', $page.content ) )|wash}</li>
    <li>{'approval_mail_stage'|i18n( 'extension/expworkflow',, hash( '%stage', $page.stage ) )|wash}</li>
    <li>{'approval_mail_workflow'|i18n( 'extension/expworkflow',, hash( '%workflow', $page.workflow ) )|wash}</li>
    <li class="expwf-approve-transition">{'mail_link_transition'|i18n( 'extension/expworkflow',, hash( '%transition', $page.transition ) )|wash}</li>
</ul>
<p class="expwf-approve-user">{'mail_link_as_user'|i18n( 'extension/expworkflow',, hash( '%user', $page.user ) )|wash}</p>
{if $page.needed|gt( 0 )}
<p class="expwf-approve-votes">{'mail_link_votes'|i18n( 'extension/expworkflow',, hash( '%votes', $page.votes, '%needed', $page.needed ) )|wash}</p>
{/if}
{if $error}
<p class="expwf-approve-message expwf-approve-bad" role="alert">{$error|wash}</p>
{/if}
<form class="expwf-approve-form" method="post" action="{$action|wash}">
    <label class="expwf-approve-label" for="expwf-approve-comment">{'mail_link_comment'|i18n( 'extension/expworkflow' )|wash}{if $page.commentRequired} <span class="expwf-approve-required">{'mail_link_comment_required'|i18n( 'extension/expworkflow' )|wash}</span>{/if}</label>
    <textarea class="expwf-approve-comment" id="expwf-approve-comment" name="Comment" rows="4"{if $page.commentRequired} required{/if}>{$comment|wash}</textarea>
    {if $form_token}<input type="hidden" name="{$form_token.name|wash}" value="{$form_token.value|wash}" />{/if}
    <button class="expwf-approve-button" type="submit" name="ConfirmButton" value="1">{'mail_link_confirm'|i18n( 'extension/expworkflow' )|wash}</button>
</form>
{else}
<p class="expwf-approve-message{if $answer.outcome|eq( 'refused' )} expwf-approve-bad{else} expwf-approve-ok{/if}" role="status">{$message|wash}</p>
{if $error}
<p class="expwf-approve-detail">{$error|wash}</p>
{/if}
{/if}
</main>
