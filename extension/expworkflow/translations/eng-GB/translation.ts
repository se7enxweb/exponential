<?xml version="1.0" encoding="utf-8"?>
<!DOCTYPE TS>
<TS version="2.0" language="eng_GB">
<context>
    <name>design/admin/parts/setup/menu</name>
    <message>
        <source>Editorial workflows</source>
        <translation>Editorial workflows</translation>
    </message>
    <message>
        <source>Design the stages and transitions of editorial workflows.</source>
        <translation>Design the stages and transitions of editorial workflows.</translation>
    </message>
    <message>
        <source>Publishing overview</source>
        <translation>Publishing overview</translation>
    </message>
    <message>
        <source>Where contents stand in their workflows.</source>
        <translation>Where contents stand in their workflows.</translation>
    </message>
    <message>
        <source>Editorial dashboard</source>
        <translation>Editorial dashboard</translation>
    </message>
    <message>
        <source>Contents awaiting review and the stages of their workflows.</source>
        <translation>Contents awaiting review and the stages of their workflows.</translation>
    </message>
    <message>
        <source>Webhooks</source>
        <translation>Webhooks</translation>
    </message>
    <message>
        <source>Notify other systems when a workflow event fires.</source>
        <translation>Notify other systems when a workflow event fires.</translation>
    </message>
</context>
<context>
    <name>extension/expworkflow</name>
    <message>
        <source>share_notes_invalid</source>
        <translation>The option "share_notes" must be true or false.</translation>
    </message>
    <message>
        <source>invalid_identifier</source>
        <translation>The identifier "%identifier" is not valid. Use a lowercase letter followed by lowercase letters, digits or underscores, at most 30 characters.</translation>
    </message>
    <message>
        <source>invalid_stage_id</source>
        <translation>The stage id "%id" is not valid. Use a lowercase letter followed by lowercase letters, digits or underscores, at most 30 characters.</translation>
    </message>
    <message>
        <source>duplicate_stage_id</source>
        <translation>The stage id "%id" is used more than once.</translation>
    </message>
    <message>
        <source>invalid_transition_id</source>
        <translation>The transition id "%id" is not valid. Use a lowercase letter followed by lowercase letters, digits or underscores, at most 30 characters.</translation>
    </message>
    <message>
        <source>duplicate_transition_id</source>
        <translation>The transition id "%id" is used more than once.</translation>
    </message>
    <message>
        <source>unknown_kind</source>
        <translation>The stage kind "%kind" is unknown.</translation>
    </message>
    <message>
        <source>start_missing</source>
        <translation>The start stage "%start" does not exist.</translation>
    </message>
    <message>
        <source>start_unset</source>
        <translation>No start stage is set. Choose one in the workflow panel.</translation>
    </message>
    <message>
        <source>start_kind</source>
        <translation>The start stage must not be of the kind "%kind".</translation>
    </message>
    <message>
        <source>orphan_stage</source>
        <translation>The stage "%id" cannot be reached from the start stage.</translation>
    </message>
    <message>
        <source>stage_description_invalid</source>
        <translation>The description of stage "%id" must be text of at most 200 characters.</translation>
    </message>
    <message>
        <source>no_published_reachable</source>
        <translation>No published stage can be reached from the start stage.</translation>
    </message>
    <message>
        <source>unknown_from_stage</source>
        <translation>The transition starts at the stage "%stage", which does not exist.</translation>
    </message>
    <message>
        <source>unknown_to_stage</source>
        <translation>The transition leads to the stage "%stage", which does not exist.</translation>
    </message>
    <message>
        <source>to_unset</source>
        <translation>The transition is not connected to a target stage yet.</translation>
    </message>
    <message>
        <source>unknown_trigger</source>
        <translation>The trigger "%by" is unknown.</translation>
    </message>
    <message>
        <source>submit_not_from_draft</source>
        <translation>A submit transition must leave a draft stage, not the stage "%stage".</translation>
    </message>
    <message>
        <source>duplicate_submit</source>
        <translation>The draft stage "%stage" has more than one submit transition.</translation>
    </message>
    <message>
        <source>unknown_role</source>
        <translation>The role "%role" does not exist.</translation>
    </message>
    <message>
        <source>invalid_comment_mode</source>
        <translation>The comment mode "%comment" is not valid. Allowed: %allowed.</translation>
    </message>
    <message>
        <source>waiting_dead_end</source>
        <translation>The waiting stage "%id" has no way out.</translation>
    </message>
    <message>
        <source>review_option_not_person</source>
        <translation>The options %options are only allowed on a transition triggered by a person.</translation>
    </message>
    <message>
        <source>review_option_not_from_waiting</source>
        <translation>The options %options are only allowed on a transition leaving a waiting stage, not the stage "%stage".</translation>
    </message>
    <message>
        <source>invalid_quorum</source>
        <translation>The quorum must be an object with an integer "min" of at least 1.</translation>
    </message>
    <message>
        <source>invalid_veto</source>
        <translation>The option "veto" must be true or false.</translation>
    </message>
    <message>
        <source>invalid_reviewers_may_edit</source>
        <translation>The option "reviewers_may_edit" must be true or false.</translation>
    </message>
    <message>
        <source>invalid_author_selects</source>
        <translation>"author_selects" needs a non-empty list "from_groups" and integers "min" and "max" with 1 &lt;= min &lt;= max.</translation>
    </message>
    <message>
        <source>unknown_group</source>
        <translation>The user group "%group" does not exist.</translation>
    </message>
    <message>
        <source>multiple_job_actions</source>
        <translation>The stage has %count job actions; at most one is allowed.</translation>
    </message>
    <message>
        <source>invalid_job_on</source>
        <translation>The job outcome "%on" is not valid. Allowed: %allowed.</translation>
    </message>
    <message>
        <source>job_without_job_action</source>
        <translation>The transition reacts to a job, but the stage "%stage" has no job action.</translation>
    </message>
    <message>
        <source>missing_job_path</source>
        <translation>The stage has a job action but no transition for the outcomes: %missing.</translation>
    </message>
    <message>
        <source>invalid_timer_at</source>
        <translation>The timer needs exactly one of "attribute" and "after" in "at".</translation>
    </message>
    <message>
        <source>invalid_fallback</source>
        <translation>The fallback "%fallback" is not valid. Allowed: %allowed.</translation>
    </message>
    <message>
        <source>invalid_duration</source>
        <translation>The duration "%after" is not valid.</translation>
    </message>
    <message>
        <source>invalid_remind</source>
        <translation>The reminder setting of the timer is not valid.</translation>
    </message>
    <message>
        <source>callback_hook_missing</source>
        <translation>The callback transition needs the name of a webhook in "hook".</translation>
    </message>
    <message>
        <source>callback_unknown_hook</source>
        <translation>The webhook "%hook" does not exist.</translation>
    </message>
    <message>
        <source>callback_invalid_expiry</source>
        <translation>The callback expiry "%expires" is not valid. Use a duration of more than zero and at most 90 days, for example P7D.</translation>
    </message>
    <message>
        <source>callback_person_options</source>
        <translation>A callback transition cannot have "roles" or "comment".</translation>
    </message>
    <message>
        <source>join_no_languages</source>
        <translation>The join transition needs a list of languages in "languages".</translation>
    </message>
    <message>
        <source>join_unknown_language</source>
        <translation>The language "%language" is not a content language.</translation>
    </message>
    <message>
        <source>join_duplicate</source>
        <translation>The stage "%stage" already has a join transition.</translation>
    </message>
    <message>
        <source>join_person_options</source>
        <translation>A join transition cannot have "roles" or "comment".</translation>
    </message>
    <message>
        <source>unknown_action</source>
        <translation>The action "%action" is not known.</translation>
    </message>
    <message>
        <source>timer_attribute_missing</source>
        <translation>The class "%class" has no attribute "%attribute" for the timer.</translation>
    </message>
    <message>
        <source>timer_attribute_type</source>
        <translation>The attribute "%attribute" of class "%class" is of type "%datatype", not a date or datetime.</translation>
    </message>
    <message>
        <source>queue_missing</source>
        <translation>Expqueue is not installed, but this stage or transition runs actions or a timer.</translation>
    </message>
    <message>
        <source>automatic_cycle</source>
        <translation>The stages %stages form a loop that only jobs and immediate timers move along; it can run without end. Add a person transition or a timer with a waiting time.</translation>
    </message>
    <message>
        <source>submit_target_draft</source>
        <translation>A submit transition must not lead to the draft stage "%stage".</translation>
    </message>
    <message>
        <source>state_trigger_missing</source>
        <translation>The transition is triggered by an object state but names no state group and state.</translation>
    </message>
    <message>
        <source>unknown_state_group</source>
        <translation>The state group "%group" does not exist.</translation>
    </message>
    <message>
        <source>unknown_state</source>
        <translation>The state group "%group" has no state "%state".</translation>
    </message>
    <message>
        <source>state_trigger_own_group</source>
        <translation>The transition cannot wait for a state of the workflow's own stage group "%group".</translation>
    </message>
    <message>
        <source>invalid_edit</source>
        <translation>The edit rule "%value" is not valid. Use "anyone", "author", "assignees" or "nobody".</translation>
    </message>
    <message>
        <source>edit_assignees_empty</source>
        <translation>Only the assignees may edit in this stage, but it has no assignees and no transition lets the author choose reviewers, so nobody could edit.</translation>
    </message>
    <message>
        <source>edit_conflicts_reviewer_edit</source>
        <translation>Reviewers cannot edit through a copy while the stage "%stage" lets only "%edit" edit. Use "assignees" or "anyone" for the stage, or switch "Reviewers may edit" off.</translation>
    </message>
    <message>
        <source>condition_missing</source>
        <translation>The transition is triggered by a condition but has no tests in "when".</translation>
    </message>
    <message>
        <source>condition_too_many</source>
        <translation>The condition has %count tests; at most %max are allowed.</translation>
    </message>
    <message>
        <source>condition_unknown_test</source>
        <translation>The condition test "%test" is unknown.</translation>
    </message>
    <message>
        <source>condition_test_invalid</source>
        <translation>Condition test %index needs an attribute (or, for "related", an optional class) and nothing else.</translation>
    </message>
    <message>
        <source>condition_attribute_missing</source>
        <translation>The class "%class" has no attribute "%attribute" for the condition.</translation>
    </message>
    <message>
        <source>condition_attribute_type</source>
        <translation>The test "%test" does not fit the attribute "%attribute" of class "%class" (datatype "%datatype").</translation>
    </message>
    <message>
        <source>condition_unknown_class</source>
        <translation>The class "%class" named by a "related" test does not exist.</translation>
    </message>
    <message>
        <source>action_param_missing</source>
        <translation>Action "%action" is missing a required parameter.</translation>
    </message>
    <message>
        <source>notify_no_recipient</source>
        <translation>Action "%action" needs at least one recipient in "to".</translation>
    </message>
    <message>
        <source>notify_unknown_recipient</source>
        <translation>Action "%action" names a recipient that is not known. Allowed: author, owner, assignees, user:&lt;id&gt;, group:&lt;id&gt;.</translation>
    </message>
    <message>
        <source>notify_unknown_on</source>
        <translation>Action "%action" has an "on" value that is not supported. Allowed: enter, comment, vote, transition, remind.</translation>
    </message>
    <message>
        <source>notify_on_needs_waiting_stage</source>
        <translation>Action "%action" uses "on" with "comment" or "vote" outside the on_enter of a waiting stage.</translation>
    </message>
    <message>
        <source>approval_mail_not_waiting</source>
        <translation>Action "%action" sends approval links and belongs in the on_enter of a waiting stage.</translation>
    </message>
    <message>
        <source>approval_mail_unknown_transition</source>
        <translation>Action "%action" names a transition that is not a person transition leaving this stage, or "transitions" is not a list of ids.</translation>
    </message>
    <message>
        <source>approval_mail_nothing_to_link</source>
        <translation>Action "%action" has nothing to link: no person transition leaves this stage.</translation>
    </message>
    <message>
        <source>approval_mail_subject</source>
        <translation>[%site] Decision needed: %content – %stage</translation>
    </message>
    <message>
        <source>approval_mail_content</source>
        <translation>Content: %content</translation>
    </message>
    <message>
        <source>approval_mail_stage</source>
        <translation>Stage: %stage</translation>
    </message>
    <message>
        <source>approval_mail_workflow</source>
        <translation>Workflow: %workflow</translation>
    </message>
    <message>
        <source>approval_mail_link_line</source>
        <translation>%transition: %url</translation>
    </message>
    <message>
        <source>approval_mail_expires</source>
        <translation>These links are valid until %time.</translation>
    </message>
    <message>
        <source>approval_mail_warning</source>
        <translation>This link acts for you. Do not forward this mail.</translation>
    </message>
    <message>
        <source>approval_mail_test_notice</source>
        <translation>Test mail: the links do not work.</translation>
    </message>
    <message>
        <source>mail_link_rate</source>
        <translation>Too many requests. Try again in a minute.</translation>
    </message>
    <message>
        <source>mail_link_invalid</source>
        <translation>This link is not valid.</translation>
    </message>
    <message>
        <source>mail_link_expired</source>
        <translation>This link has expired. Open the Workflow tab of the content to decide.</translation>
    </message>
    <message>
        <source>mail_link_decided</source>
        <translation>This step was already decided.</translation>
    </message>
    <message>
        <source>mail_link_used</source>
        <translation>You already decided from a link.</translation>
    </message>
    <message>
        <source>mail_link_refused</source>
        <translation>The decision is not possible.</translation>
    </message>
    <message>
        <source>mail_link_fired</source>
        <translation>Your decision was recorded.</translation>
    </message>
    <message>
        <source>mail_link_voted</source>
        <translation>Your vote was recorded: %votes of %needed votes.</translation>
    </message>
    <message>
        <source>mail_link_error</source>
        <translation>The link could not be processed. Try again later or open the Workflow tab of the content.</translation>
    </message>
    <message>
        <source>mail_link_title</source>
        <translation>Decision on a workflow step</translation>
    </message>
    <message>
        <source>mail_link_transition</source>
        <translation>Decision: %transition</translation>
    </message>
    <message>
        <source>mail_link_as_user</source>
        <translation>You decide as %user.</translation>
    </message>
    <message>
        <source>mail_link_votes</source>
        <translation>%votes of %needed votes are in.</translation>
    </message>
    <message>
        <source>mail_link_comment</source>
        <translation>Comment</translation>
    </message>
    <message>
        <source>mail_link_comment_required</source>
        <translation>(required)</translation>
    </message>
    <message>
        <source>mail_link_confirm</source>
        <translation>Confirm</translation>
    </message>
    <message>
        <source>notify_event_vote</source>
        <translation>%user voted for "%transition" (%votes of %needed).</translation>
    </message>
    <message>
        <source>notify_event_comment</source>
        <translation>%user commented: %comment</translation>
    </message>
    <message>
        <source>webhook_unknown_hook</source>
        <translation>Action "%action" names a webhook that does not exist.</translation>
    </message>
    <message>
        <source>newsletter_unavailable</source>
        <translation>The newsletter extension is not active in this siteaccess.</translation>
    </message>
    <message>
        <source>newsletter_list_missing</source>
        <translation>Choose an existing newsletter list.</translation>
    </message>
    <message>
        <source>newsletter_source_invalid</source>
        <translation>Choose the source of the edition: a template or the workflow's content.</translation>
    </message>
    <message>
        <source>newsletter_template_missing</source>
        <translation>The template must be an edition of the chosen list.</translation>
    </message>
    <message>
        <source>newsletter_segment_missing</source>
        <translation>The segment does not belong to the chosen list.</translation>
    </message>
    <message>
        <source>newsletter_delay_invalid</source>
        <translation>The delay must be a whole number of minutes from 0 to 10080.</translation>
    </message>
    <message>
        <source>expai_not_active</source>
        <translation>Action "%action" needs the expai extension, which is not active.</translation>
    </message>
    <message>
        <source>expai_no_prompt</source>
        <translation>Action "%action" needs "prompt_attribute" or "prompt".</translation>
    </message>
    <message>
        <source>expai_no_target</source>
        <translation>Action "%action" finds no text attribute for the draft; set "target_attribute".</translation>
    </message>
    <message>
        <source>params_unknown</source>
        <translation>Action "%action" takes no parameters.</translation>
    </message>
    <message>
        <source>binding_unpublished_definition</source>
        <translation>Rule %rule names the definition "%definition", which has no published version.</translation>
    </message>
    <message>
        <source>binding_tie</source>
        <translation>Rules %rule and %other are equally specific; the older rule %rule wins.</translation>
    </message>
    <message>
        <source>binding_operation_invalid</source>
        <translation>The operation "%operation" cannot be bound. Allowed: publishing, deleting, moving, hiding, removing a location, registering an account.</translation>
    </message>
    <message>
        <source>binding_unknown_state</source>
        <translation>Rule %rule starts on the state "%state", which does not exist.</translation>
    </message>
    <message>
        <source>binding_state_own_group</source>
        <translation>A rule cannot start the workflow on a state of its own stage group "%group".</translation>
    </message>
    <message>
        <source>binding_state_with_operation</source>
        <translation>A rule that starts on a state cannot also name another operation.</translation>
    </message>
    <message>
        <source>definition_never_runs</source>
        <translation>The published workflow "%definition" is not bound by any enabled rule, so it never runs.</translation>
    </message>
    <message>
        <source>callback_not_ready</source>
        <translation>The workflow "%definition" has a callback transition, but callbacks are not ready: enable them, set a token key and the base URL.</translation>
    </message>
    <message>
        <source>gate_missing</source>
        <translation>A trigger that publishes content has no workflow publish gate.</translation>
    </message>
    <message>
        <source>gate_twice</source>
        <translation>The workflow publish gate is used %count times in one trigger.</translation>
    </message>
    <message>
        <source>double_approval</source>
        <translation>Class "%class": the old approval (event %event) may apply in addition to a workflow.</translation>
    </message>
    <message>
        <source>Workflow task</source>
        <translation>Workflow task</translation>
    </message>
    <message>
        <source>[%sitename] Workflow: %message</source>
        <translation>[%sitename] Workflow: %message</translation>
    </message>
    <message>
        <source>This action is not available for you on this task.</source>
        <translation>This action is not available for you on this task.</translation>
    </message>
    <message>
        <source>The transition was fired.</source>
        <translation>The transition was fired.</translation>
    </message>
    <message>
        <source>This transition needs a comment.</source>
        <translation>This transition needs a comment.</translation>
    </message>
    <message>
        <source>The transition could not be fired.</source>
        <translation>The transition could not be fired.</translation>
    </message>
    <message>
        <source>Workflow duplicated.</source>
        <translation>Workflow duplicated.</translation>
    </message>
    <message>
        <source>Workflow archived.</source>
        <translation>Workflow archived.</translation>
    </message>
    <message>
        <source>Running instances moved.</source>
        <translation>Running instances moved.</translation>
    </message>
    <message>
        <source>Refused instances:</source>
        <translation>Refused instances:</translation>
    </message>
    <message>
        <source>The action failed.</source>
        <translation>The action failed.</translation>
    </message>
    <message>
        <source>Enter an identifier for the copy.</source>
        <translation>Enter an identifier for the copy.</translation>
    </message>
    <message>
        <source>Webhooks</source>
        <translation>Webhooks</translation>
    </message>
    <message>
        <source>New webhook</source>
        <translation>New webhook</translation>
    </message>
    <message>
        <source>Editorial workflows</source>
        <translation>Editorial workflows</translation>
    </message>
    <message>
        <source>Workflow</source>
        <translation>Workflow</translation>
    </message>
    <message>
        <source>Published version</source>
        <translation>Published version</translation>
    </message>
    <message>
        <source>Bindings</source>
        <translation>Bindings</translation>
    </message>
    <message>
        <source>Running instances</source>
        <translation>Running instances</translation>
    </message>
    <message>
        <source>Actions</source>
        <translation>Actions</translation>
    </message>
    <message>
        <source>none</source>
        <translation>none</translation>
    </message>
    <message>
        <source>Edit</source>
        <translation>Edit</translation>
    </message>
    <message>
        <source>Duplicate</source>
        <translation>Duplicate</translation>
    </message>
    <message>
        <source>Identifier of the copy</source>
        <translation>Identifier of the copy</translation>
    </message>
    <message>
        <source>New identifier</source>
        <translation>New identifier</translation>
    </message>
    <message>
        <source>Archive</source>
        <translation>Archive</translation>
    </message>
    <message>
        <source>Move running instances to v%version</source>
        <translation>Move running instances to v%version</translation>
    </message>
    <message>
        <source>No workflows yet.</source>
        <translation>No workflows yet.</translation>
    </message>
    <message>
        <source>Publishing overview</source>
        <translation>Publishing overview</translation>
    </message>
    <message>
        <source>Editorial dashboard</source>
        <translation>Editorial dashboard</translation>
    </message>
    <message>
        <source>Class</source>
        <translation>Class</translation>
    </message>
    <message>
        <source>Subtree</source>
        <translation>Subtree</translation>
    </message>
    <message>
        <source>Language</source>
        <translation>Language</translation>
    </message>
    <message>
        <source>Assigned to me</source>
        <translation>Assigned to me</translation>
    </message>
    <message>
        <source>Overdue</source>
        <translation>Overdue</translation>
    </message>
    <message>
        <source>Filter</source>
        <translation>Filter</translation>
    </message>
    <message>
        <source>Author</source>
        <translation>Author</translation>
    </message>
    <message>
        <source>Assignees</source>
        <translation>Assignees</translation>
    </message>
    <message>
        <source>Time in stage</source>
        <translation>Time in stage</translation>
    </message>
    <message>
        <source>Next timer</source>
        <translation>Next timer</translation>
    </message>
    <message>
        <source>Votes</source>
        <translation>Votes</translation>
    </message>
    <message>
        <source>Open workflow tab</source>
        <translation>Open workflow tab</translation>
    </message>
    <message>
        <source>Previous page</source>
        <translation>Previous page</translation>
    </message>
    <message>
        <source>Next page</source>
        <translation>Next page</translation>
    </message>
    <message>
        <source>No contents in this stage.</source>
        <translation>No contents in this stage.</translation>
    </message>
    <message>
        <source>No transition you may fire leads to this stage.</source>
        <translation>No transition you may fire leads to this stage.</translation>
    </message>
    <message>
        <source>Several transitions lead to this stage: use the buttons on the card.</source>
        <translation>Several transitions lead to this stage: use the buttons on the card.</translation>
    </message>
    <message>
        <source>This transition needs a comment: fire it from the Workflow tab.</source>
        <translation>This transition needs a comment: fire it from the Workflow tab.</translation>
    </message>
    <message>
        <source>Collapse column</source>
        <translation>Collapse column</translation>
    </message>
    <message>
        <source>Expand column</source>
        <translation>Expand column</translation>
    </message>
    <message>
        <source>Reset filters</source>
        <translation>Reset filters</translation>
    </message>
    <message>
        <source>Cards on this board</source>
        <translation>Cards on this board</translation>
    </message>
    <message>
        <source>Cards in this stage</source>
        <translation>Cards in this stage</translation>
    </message>
    <message>
        <source>Drag a card to another stage or use its buttons.</source>
        <translation>Drag a card to another stage or use its buttons.</translation>
    </message>
    <message>
        <source>Scroll sideways to see all stages.</source>
        <translation>Scroll sideways to see all stages.</translation>
    </message>
    <message>
        <source>Comments</source>
        <translation>Comments</translation>
    </message>
    <message>
        <source>No workflows to show.</source>
        <translation>No workflows to show.</translation>
    </message>
    <message>
        <source>%days d %hours h</source>
        <translation>%days d %hours h</translation>
    </message>
    <message>
        <source>%hours h %minutes min</source>
        <translation>%hours h %minutes min</translation>
    </message>
    <message>
        <source>%minutes min</source>
        <translation>%minutes min</translation>
    </message>
    <message>
        <source>Definitions and bindings</source>
        <translation>Definitions and bindings</translation>
    </message>
    <message>
        <source>disabled</source>
        <translation>disabled</translation>
    </message>
    <message>
        <source>Kernel workflows and triggers</source>
        <translation>Kernel workflows and triggers</translation>
    </message>
    <message>
        <source>Trigger</source>
        <translation>Trigger</translation>
    </message>
    <message>
        <source>Events</source>
        <translation>Events</translation>
    </message>
    <message>
        <source>Running work</source>
        <translation>Running work</translation>
    </message>
    <message>
        <source>Instances per stage</source>
        <translation>Instances per stage</translation>
    </message>
    <message>
        <source>Overdue timers</source>
        <translation>Overdue timers</translation>
    </message>
    <message>
        <source>Long-waiting watchers</source>
        <translation>Long-waiting watchers</translation>
    </message>
    <message>
        <source>Dead letters</source>
        <translation>Dead letters</translation>
    </message>
    <message>
        <source>Drift</source>
        <translation>Drift</translation>
    </message>
    <message>
        <source>Comment (required)</source>
        <translation>Comment (required)</translation>
    </message>
    <message>
        <source>Comment (optional)</source>
        <translation>Comment (optional)</translation>
    </message>
    <message>
        <source>You have no action on this task.</source>
        <translation>You have no action on this task.</translation>
    </message>
    <message>
        <source>This task is closed.</source>
        <translation>This task is closed.</translation>
    </message>
    <message>
        <source>Content</source>
        <translation>Content</translation>
    </message>
    <message>
        <source>Workflow publish gate</source>
        <translation>Workflow publish gate</translation>
    </message>
    <message>
        <source>Workflow change gate</source>
        <translation>Workflow change gate</translation>
    </message>
    <message>
        <source>Workflow account gate</source>
        <translation>Workflow account gate</translation>
    </message>
    <message>
        <source>New workflow</source>
        <translation>New workflow</translation>
    </message>
    <message>
        <source>The queue is not installed.</source>
        <translation>The queue is not installed.</translation>
    </message>
    <message>
        <source>The comment was added.</source>
        <translation>The comment was added.</translation>
    </message>
    <message>
        <source>The comment is empty.</source>
        <translation>The comment is empty.</translation>
    </message>
    <message>
        <source>The comment could not be added.</source>
        <translation>The comment could not be added.</translation>
    </message>
    <message>
        <source>Name</source>
        <translation>Name</translation>
    </message>
    <message>
        <source>Address</source>
        <translation>Address</translation>
    </message>
    <message>
        <source>Status</source>
        <translation>Status</translation>
    </message>
    <message>
        <source>Last delivery</source>
        <translation>Last delivery</translation>
    </message>
    <message>
        <source>enabled</source>
        <translation>enabled</translation>
    </message>
    <message>
        <source>no answer</source>
        <translation>no answer</translation>
    </message>
    <message>
        <source>Delivery log</source>
        <translation>Delivery log</translation>
    </message>
    <message>
        <source>Disable</source>
        <translation>Disable</translation>
    </message>
    <message>
        <source>Enable</source>
        <translation>Enable</translation>
    </message>
    <message>
        <source>No webhooks yet.</source>
        <translation>No webhooks yet.</translation>
    </message>
    <message>
        <source>Edit webhook</source>
        <translation>Edit webhook</translation>
    </message>
    <message>
        <source>Address (URL)</source>
        <translation>Address (URL)</translation>
    </message>
    <message>
        <source>Secret reference</source>
        <translation>Secret reference</translation>
    </message>
    <message>
        <source>Events (JSON list)</source>
        <translation>Events (JSON list)</translation>
    </message>
    <message>
        <source>Payload template (empty: default JSON body)</source>
        <translation>Payload template (empty: default JSON body)</translation>
    </message>
    <message>
        <source>Enabled</source>
        <translation>Enabled</translation>
    </message>
    <message>
        <source>Save</source>
        <translation>Save</translation>
    </message>
    <message>
        <source>Cancel</source>
        <translation>Cancel</translation>
    </message>
    <message>
        <source>Send test</source>
        <translation>Send test</translation>
    </message>
    <message>
        <source>Delivery log: %name</source>
        <translation>Delivery log: %name</translation>
    </message>
    <message>
        <source>Back to the webhooks</source>
        <translation>Back to the webhooks</translation>
    </message>
    <message>
        <source>Time</source>
        <translation>Time</translation>
    </message>
    <message>
        <source>Instance</source>
        <translation>Instance</translation>
    </message>
    <message>
        <source>Attempt</source>
        <translation>Attempt</translation>
    </message>
    <message>
        <source>Answer</source>
        <translation>Answer</translation>
    </message>
    <message>
        <source>Newer</source>
        <translation>Newer</translation>
    </message>
    <message>
        <source>Older</source>
        <translation>Older</translation>
    </message>
    <message>
        <source>No deliveries yet.</source>
        <translation>No deliveries yet.</translation>
    </message>
    <message>
        <source>Test send: %name</source>
        <translation>Test send: %name</translation>
    </message>
    <message>
        <source>Status code</source>
        <translation>Status code</translation>
    </message>
    <message>
        <source>No test was sent.</source>
        <translation>No test was sent.</translation>
    </message>
    <message>
        <source>Back to the webhook</source>
        <translation>Back to the webhook</translation>
    </message>
    <message>
        <source>Notify other systems when a workflow event fires.</source>
        <translation>Notify other systems when a workflow event fires.</translation>
    </message>
    <message>
        <source>hook_name_invalid</source>
        <translation>The name must not be empty and at most 100 characters long.</translation>
    </message>
    <message>
        <source>hook_name_taken</source>
        <translation>A webhook with this name already exists.</translation>
    </message>
    <message>
        <source>hook_url_no_host</source>
        <translation>The address has no host.</translation>
    </message>
    <message>
        <source>hook_url_credentials</source>
        <translation>The address must not contain credentials.</translation>
    </message>
    <message>
        <source>hook_url_scheme</source>
        <translation>The address must start with https://.</translation>
    </message>
    <message>
        <source>hook_url_http</source>
        <translation>Unencrypted http is not allowed; use https.</translation>
    </message>
    <message>
        <source>hook_secret_ref_invalid</source>
        <translation>The secret reference is invalid.</translation>
    </message>
    <message>
        <source>hook_secret_unresolved</source>
        <translation>The secret reference "%ref" is not set on this server.</translation>
    </message>
    <message>
        <source>hook_secret_env_not_allowed</source>
        <translation>Only environment variables starting with %prefix may be used as a secret.</translation>
    </message>
    <message>
        <source>hook_secret_reserved</source>
        <translation>This secret is kept for the links of the approval mail and cannot sign a webhook.</translation>
    </message>
    <message>
        <source>hook_events_invalid</source>
        <translation>The events must be a non-empty JSON list of entries with definition and at most one of transition or stage.</translation>
    </message>
    <message>
        <source>hook_event_unknown_event</source>
        <translation>The site event "%event" is not registered.</translation>
    </message>
    <message>
        <source>hook_event_scope_invalid</source>
        <translation>The scope must be a non-empty text of at most 100 characters.</translation>
    </message>
    <message>
        <source>hook_tpl_site_event</source>
        <translation>Body templates apply only to workflow events.</translation>
    </message>
    <message>
        <source>Event</source>
        <translation>Event</translation>
    </message>
    <message>
        <source>Scope</source>
        <translation>Scope</translation>
    </message>
    <message>
        <source>Registered site events</source>
        <translation>Registered site events</translation>
    </message>
    <message>
        <source>hook_event_unknown_definition</source>
        <translation>The workflow "%definition" does not exist.</translation>
    </message>
    <message>
        <source>hook_event_only_in_draft</source>
        <translation>"%id" in "%definition" exists only in the draft, not in the published version.</translation>
    </message>
    <message>
        <source>hook_event_unknown_id</source>
        <translation>"%id" does not exist in "%definition".</translation>
    </message>
    <message>
        <source>hook_template_invalid</source>
        <translation>The payload template is invalid.</translation>
    </message>
    <message>
        <source>Replaceable extensions</source>
        <translation>Replaceable extensions</translation>
    </message>
    <message>
        <source>Outward deliveries</source>
        <translation>Outward deliveries</translation>
    </message>
    <message>
        <source>Delivery switch</source>
        <translation>Delivery switch</translation>
    </message>
    <message>
        <source>Stage</source>
        <translation>Stage</translation>
    </message>
    <message>
        <source>Transition</source>
        <translation>Transition</translation>
    </message>
    <message>
        <source>Failing webhooks</source>
        <translation>Failing webhooks</translation>
    </message>
    <message>
        <source>Import with</source>
        <translation>Import with</translation>
    </message>
    <message>
        <source>Replaced by the feature</source>
        <translation>Replaced by the feature</translation>
    </message>
    <message>
        <source>The delivery switch is off: nothing leaves the site, so every delivery is recorded without an answer.</source>
        <translation>The delivery switch is off: nothing leaves the site, so every delivery is recorded without an answer.</translation>
    </message>
    <message>
        <source>Workflows and their bindings, the publish triggers of the kernel and the work that is running now. Read-only.</source>
        <translation>Workflows and their bindings, the publish triggers of the kernel and the work that is running now. Read-only.</translation>
    </message>
    <message>
        <source>d</source>
        <translation>d</translation>
    </message>
    <message>
        <source>h</source>
        <translation>h</translation>
    </message>
    <message>
        <source>min</source>
        <translation>min</translation>
    </message>
    <message>
        <source>s</source>
        <translation>s</translation>
    </message>
    <message>
        <source>This card is being processed; wait for the answer.</source>
        <translation>This card is being processed; wait for the answer.</translation>
    </message>
    <message>
        <source>Not sent: outward delivery is switched off.</source>
        <translation>Not sent: outward delivery is switched off.</translation>
    </message>
    <message>
        <source>Not sent: suppressed (%reason).</source>
        <translation>Not sent: suppressed (%reason).</translation>
    </message>
    <message>
        <source>Deletion waits for approval</source>
        <translation>Deletion waits for approval</translation>
    </message>
    <message>
        <source>Deletion (to trash) waits for approval</source>
        <translation>Deletion (to trash) waits for approval</translation>
    </message>
    <message>
        <source>Move to %parent waits for approval</source>
        <translation>Move to %parent waits for approval</translation>
    </message>
    <message>
        <source>Hiding waits for approval</source>
        <translation>Hiding waits for approval</translation>
    </message>
    <message>
        <source>Removal of the location %location waits for approval</source>
        <translation>Removal of the location %location waits for approval</translation>
    </message>
    <message>
        <source>Account approval</source>
        <translation>Account approval</translation>
    </message>
</context>
<context>
    <name>extension/expworkflow/editor</name>
    <message>
        <source>Reminder</source>
        <translation>Reminder</translation>
    </message>
    <message>
        <source>subtree %s</source>
        <translation>subtree %s</translation>
    </message>
    <message>
        <source>section %s</source>
        <translation>section %s</translation>
    </message>
    <message>
        <source>language %s</source>
        <translation>language %s</translation>
    </message>
    <message>
        <source>priority %s</source>
        <translation>priority %s</translation>
    </message>
    <message>
        <source>class %s</source>
        <translation>class %s</translation>
    </message>
    <message>
        <source>v%s published</source>
        <translation>v%s published</translation>
    </message>
    <message>
        <source>Archived</source>
        <translation>Archived</translation>
    </message>
    <message>
        <source>%1 running instances on v%2</source>
        <translation>%1 running instances on v%2</translation>
    </message>
    <message>
        <source>System</source>
        <translation>System</translation>
    </message>
    <message>
        <source>Job</source>
        <translation>Job</translation>
    </message>
    <message>
        <source>%user (via mail link)</source>
        <translation>%user (via mail link)</translation>
    </message>
    <message>
        <source>External system "%hook"</source>
        <translation>External system "%hook"</translation>
    </message>
    <message>
        <source>Waiting for the external system "%hook" (accepted until %time).</source>
        <translation>Waiting for the external system "%hook" (accepted until %time).</translation>
    </message>
    <message>
        <source>Mail link</source>
        <translation>Mail link</translation>
    </message>
    <message>
        <source>Timer</source>
        <translation>Timer</translation>
    </message>
    <message>
        <source>Person</source>
        <translation>Person</translation>
    </message>
    <message>
        <source>Saved, not published yet: an automatic step (job, timer, object state or condition) moves this stage on; the version is published when the workflow reaches its published stage.</source>
        <translation>Saved, not published yet: an automatic step (job, timer, object state or condition) moves this stage on; the version is published when the workflow reaches its published stage.</translation>
    </message>
    <message>
        <source>Not published: no transition of this stage sends the version on (Submit for approval).</source>
        <translation>Not published: no transition of this stage sends the version on (Submit for approval).</translation>
    </message>
    <message>
        <source>Not published: the next stage needs more reviewers than are chosen.</source>
        <translation>Not published: the next stage needs more reviewers than are chosen.</translation>
    </message>
    <message>
        <source>Not published: the stage "%stage" does not allow this user to edit or publish the content.</source>
        <translation>Not published: the stage "%stage" does not allow this user to edit or publish the content.</translation>
    </message>
    <message>
        <source>Not published: the workflow was in a state the publish gate did not expect.</source>
        <translation>Not published: the workflow was in a state the publish gate did not expect.</translation>
    </message>
    <message>
        <source>Not published: the publish gate stopped on an error; the version stays a draft. See the error log.</source>
        <translation>Not published: the publish gate stopped on an error; the version stays a draft. See the error log.</translation>
    </message>
    <message>
        <source>Another request for the same change was refused: this one is already waiting for approval.</source>
        <translation>Another request for the same change was refused: this one is already waiting for approval.</translation>
    </message>
    <message>
        <source>Not carried out: the change no longer applied when it was approved.</source>
        <translation>Not carried out: the change no longer applied when it was approved.</translation>
    </message>
    <message>
        <source>Dropped: another object of the same request was refused, so none of it is carried out.</source>
        <translation>Dropped: another object of the same request was refused, so none of it is carried out.</translation>
    </message>
    <message>
        <source>Not enabled yet: the registration waits for approval; the account stays disabled until the workflow approves it.</source>
        <translation>Not enabled yet: the registration waits for approval; the account stays disabled until the workflow approves it.</translation>
    </message>
    <message>
        <source>Refused: the registration was not approved, so the account stays disabled.</source>
        <translation>Refused: the registration was not approved, so the account stays disabled.</translation>
    </message>
    <message>
        <source>Enabled: the registration was approved, so the account is enabled and its registration is finished.</source>
        <translation>Enabled: the registration was approved, so the account is enabled and its registration is finished.</translation>
    </message>
    <message>
        <source>Approved, but the applicant has not confirmed the e-mail address yet: the account is enabled when the confirmation link is clicked.</source>
        <translation>Approved, but the applicant has not confirmed the e-mail address yet: the account is enabled when the confirmation link is clicked.</translation>
    </message>
    <message>
        <source>Enabled outside the cron part (confirmation link or administrator): the cron part leaves this account alone from now on, also when it is disabled later.</source>
        <translation>Enabled outside the cron part (confirmation link or administrator): the cron part leaves this account alone from now on, also when it is disabled later.</translation>
    </message>
    <message>
        <source>Enabled, but the registration is not finished yet: the next cron run finishes it.</source>
        <translation>Enabled, but the registration is not finished yet: the next cron run finishes it.</translation>
    </message>
    <message>
        <source>Disabled again before the registration was finished: the cron part does not finish it and leaves this account alone.</source>
        <translation>Disabled again before the registration was finished: the cron part does not finish it and leaves this account alone.</translation>
    </message>
    <message>
        <source>The cron part could not enable the approved account (%class); the error log has the details. The next run tries again.</source>
        <translation>The cron part could not enable the approved account (%class); the error log has the details. The next run tries again.</translation>
    </message>
    <message>
        <source>The cron part gave up enabling the approved account after repeated failures; the account stays disabled until an administrator enables it.</source>
        <translation>The cron part gave up enabling the approved account after repeated failures; the account stays disabled until an administrator enables it.</translation>
    </message>
    <message>
        <source>The cron sweep could not complete a timer or job step (%class); the error log has the details.</source>
        <translation>The cron sweep could not complete a timer or job step (%class); the error log has the details.</translation>
    </message>
    <message>
        <source>The cron sweep gave up on a timer or job step after repeated failures; the instance waits in its stage.</source>
        <translation>The cron sweep gave up on a timer or job step after repeated failures; the instance waits in its stage.</translation>
    </message>
    <message>
        <source>Test</source>
        <translation>Test</translation>
    </message>
    <message>
        <source>Node ID</source>
        <translation>Node ID</translation>
    </message>
    <message>
        <source>The node ID is shown in the Details of the content and in its address (content/view/full/&lt;ID&gt;). Or search for the content:</source>
        <translation>The node ID is shown in the Details of the content and in its address (content/view/full/&lt;ID&gt;). Or search for the content:</translation>
    </message>
    <message>
        <source>Search content</source>
        <translation>Search content</translation>
    </message>
    <message>
        <source>Search</source>
        <translation>Search</translation>
    </message>
    <message>
        <source>Nothing found.</source>
        <translation>Nothing found.</translation>
    </message>
    <message>
        <source>%1 (%2), node %3</source>
        <translation>%1 (%2), node %3</translation>
    </message>
    <message>
        <source>Simulated stage: %s</source>
        <translation>Simulated stage: %s</translation>
    </message>
    <message>
        <source>Enter a node ID first.</source>
        <translation>Enter a node ID first.</translation>
    </message>
    <message>
        <source>Reset</source>
        <translation>Reset</translation>
    </message>
    <message>
        <source>No transition leaves this stage.</source>
        <translation>No transition leaves this stage.</translation>
    </message>
    <message>
        <source>No steps yet.</source>
        <translation>No steps yet.</translation>
    </message>
    <message>
        <source>Timer %1 is due: %2</source>
        <translation>Timer %1 is due: %2</translation>
    </message>
    <message>
        <source>The path stopped: %s</source>
        <translation>The path stopped: %s</translation>
    </message>
    <message>
        <source>Versions</source>
        <translation>Versions</translation>
    </message>
    <message>
        <source>Open</source>
        <translation>Open</translation>
    </message>
    <message>
        <source>%1 of %2 versions shown.</source>
        <translation>%1 of %2 versions shown.</translation>
    </message>
    <message>
        <source>Delete draft</source>
        <translation>Delete draft</translation>
    </message>
    <message>
        <source>Delete draft v%d? This cannot be undone.</source>
        <translation>Delete draft v%d? This cannot be undone.</translation>
    </message>
    <message>
        <source>Delete</source>
        <translation>Delete</translation>
    </message>
    <message>
        <source>Keep</source>
        <translation>Keep</translation>
    </message>
    <message>
        <source>Deleted draft v%d.</source>
        <translation>Deleted draft v%d.</translation>
    </message>
    <message>
        <source>v%1 (%2) is read-only. Open the current version to edit.</source>
        <translation>v%1 (%2) is read-only. Open the current version to edit.</translation>
    </message>
    <message>
        <source>Sends data outside</source>
        <translation>Sends data outside</translation>
    </message>
    <message>
        <source>Transition fired.</source>
        <translation>Transition fired.</translation>
    </message>
    <message>
        <source>Workflow started.</source>
        <translation>Workflow started.</translation>
    </message>
    <message>
        <source>The action failed.</source>
        <translation>The action failed.</translation>
    </message>
    <message>
        <source>This transition needs a comment.</source>
        <translation>This transition needs a comment.</translation>
    </message>
    <message>
        <source>No workflow is running for this content.</source>
        <translation>No workflow is running for this content.</translation>
    </message>
    <message>
        <source>Version %version</source>
        <translation>Version %version</translation>
    </message>
    <message>
        <source>Editing is locked in this stage.</source>
        <translation>Editing is locked in this stage.</translation>
    </message>
    <message>
        <source>Only the author may edit in this stage.</source>
        <translation>Only the author may edit in this stage.</translation>
    </message>
    <message>
        <source>Only the stage's assignees may edit in this stage.</source>
        <translation>Only the stage's assignees may edit in this stage.</translation>
    </message>
    <message>
        <source>Current stage:</source>
        <translation>Current stage:</translation>
    </message>
    <message>
        <source>Waiting for a job:</source>
        <translation>Waiting for a job:</translation>
    </message>
    <message>
        <source>Waiting for a job.</source>
        <translation>Waiting for a job.</translation>
    </message>
    <message>
        <source>Pending timers</source>
        <translation>Pending timers</translation>
    </message>
    <message>
        <source>Comment</source>
        <translation>Comment</translation>
    </message>
    <message>
        <source>History</source>
        <translation>History</translation>
    </message>
    <message>
        <source>Draft version %version</source>
        <translation>Draft version %version</translation>
    </message>
    <message>
        <source>Start workflow</source>
        <translation>Start workflow</translation>
    </message>
    <message>
        <source>Workflow</source>
        <translation>Workflow</translation>
    </message>
    <message>
        <source>Where the versions of this content are in their workflow</source>
        <translation>Where the versions of this content are in their workflow</translation>
    </message>
    <message>
        <source>The workflow data could not be read.</source>
        <translation>The workflow data could not be read.</translation>
    </message>
    <message>
        <source>The drawing library did not load.</source>
        <translation>The drawing library did not load.</translation>
    </message>
    <message>
        <source>+ Stage</source>
        <translation>+ Stage</translation>
    </message>
    <message>
        <source>+ Person transition</source>
        <translation>+ Person transition</translation>
    </message>
    <message>
        <source>+ Job transition</source>
        <translation>+ Job transition</translation>
    </message>
    <message>
        <source>+ Timer transition</source>
        <translation>+ Timer transition</translation>
    </message>
    <message>
        <source>+ Object state transition</source>
        <translation>+ Object state transition</translation>
    </message>
    <message>
        <source>Create a state group first: besides the group of this workflow there is none to choose from.</source>
        <translation>Create a state group first: besides the group of this workflow there is none to choose from.</translation>
    </message>
    <message>
        <source>Remove transition</source>
        <translation>Remove transition</translation>
    </message>
    <message>
        <source>Select a stage first.</source>
        <translation>Select a stage first.</translation>
    </message>
    <message>
        <source>Transition %s added: drag from its new output on the right edge of the stage to the target stage.</source>
        <translation>Transition %s added: drag from its new output on the right edge of the stage to the target stage.</translation>
    </message>
    <message>
        <source>Select a stage or a transition.</source>
        <translation>Select a stage or a transition.</translation>
    </message>
    <message>
        <source>Stage</source>
        <translation>Stage</translation>
    </message>
    <message>
        <source>Transition</source>
        <translation>Transition</translation>
    </message>
    <message>
        <source>Identifier</source>
        <translation>Identifier</translation>
    </message>
    <message>
        <source>Technical name in the stored workflow and of the object state: lowercase letters, digits and underscores. A new entry takes it from the name until you change it here.</source>
        <translation>Technical name in the stored workflow and of the object state: lowercase letters, digits and underscores. A new entry takes it from the name until you change it here.</translation>
    </message>
    <message>
        <source>Name</source>
        <translation>Name</translation>
    </message>
    <message>
        <source>Kind</source>
        <translation>Kind</translation>
    </message>
    <message>
        <source>Who may edit</source>
        <translation>Who may edit</translation>
    </message>
    <message>
        <source>Anyone</source>
        <translation>Anyone</translation>
    </message>
    <message>
        <source>Editing is not restricted by this stage.</source>
        <translation>Editing is not restricted by this stage.</translation>
    </message>
    <message>
        <source>Only the author of the version in the workflow may edit.</source>
        <translation>Only the author of the version in the workflow may edit.</translation>
    </message>
    <message>
        <source>Only the assignees of the stage or the reviewers chosen for it may edit.</source>
        <translation>Only the assignees of the stage or the reviewers chosen for it may edit.</translation>
    </message>
    <message>
        <source>Nobody</source>
        <translation>Nobody</translation>
    </message>
    <message>
        <source>Nobody may edit while content is in this stage.</source>
        <translation>Nobody may edit while content is in this stage.</translation>
    </message>
    <message>
        <source>Locked</source>
        <translation>Locked</translation>
    </message>
    <message>
        <source>Colour</source>
        <translation>Colour</translation>
    </message>
    <message>
        <source>Description</source>
        <translation>Description</translation>
    </message>
    <message>
        <source>State group</source>
        <translation>State group</translation>
    </message>
    <message>
        <source>Own group of this workflow</source>
        <translation>Own group of this workflow</translation>
    </message>
    <message>
        <source>Object state</source>
        <translation>Object state</translation>
    </message>
    <message>
        <source>Moves on when the object gets the state %state.</source>
        <translation>Moves on when the object gets the state %state.</translation>
    </message>
    <message>
        <source>Started because the state %state was assigned.</source>
        <translation>Started because the state %state was assigned.</translation>
    </message>
    <message>
        <source>The state "%s" will be created when the workflow is published.</source>
        <translation>The state "%s" will be created when the workflow is published.</translation>
    </message>
    <message>
        <source>Minimum votes</source>
        <translation>Minimum votes</translation>
    </message>
    <message>
        <source>Veto</source>
        <translation>Veto</translation>
    </message>
    <message>
        <source>Reviewer chosen by the author</source>
        <translation>Reviewer chosen by the author</translation>
    </message>
    <message>
        <source>From groups</source>
        <translation>From groups</translation>
    </message>
    <message>
        <source>At least</source>
        <translation>At least</translation>
    </message>
    <message>
        <source>At most</source>
        <translation>At most</translation>
    </message>
    <message>
        <source>Reviewers may edit</source>
        <translation>Reviewers may edit</translation>
    </message>
    <message>
        <source>Assignee groups</source>
        <translation>Assignee groups</translation>
    </message>
    <message>
        <source>Actions on entering</source>
        <translation>Actions on entering</translation>
    </message>
    <message>
        <source>Roles</source>
        <translation>Roles</translation>
    </message>
    <message>
        <source>Submit for approval</source>
        <translation>Submit for approval</translation>
    </message>
    <message>
        <source>Fires when the job is</source>
        <translation>Fires when the job is</translation>
    </message>
    <message>
        <source>Date attribute</source>
        <translation>Date attribute</translation>
    </message>
    <message>
        <source>After (ISO 8601 duration)</source>
        <translation>After (ISO 8601 duration)</translation>
    </message>
    <message>
        <source>Fires</source>
        <translation>Fires</translation>
    </message>
    <message>
        <source>At the date in an attribute of the content</source>
        <translation>At the date in an attribute of the content</translation>
    </message>
    <message>
        <source>After a time in this stage</source>
        <translation>After a time in this stage</translation>
    </message>
    <message>
        <source>No bound class has a date attribute yet: bind a class, or type the identifier of the attribute.</source>
        <translation>No bound class has a date attribute yet: bind a class, or type the identifier of the attribute.</translation>
    </message>
    <message>
        <source>Attribute identifier</source>
        <translation>Attribute identifier</translation>
    </message>
    <message>
        <source>A fixed calendar date is not supported: use a date attribute of the content (for example its publish date) instead.</source>
        <translation>A fixed calendar date is not supported: use a date attribute of the content (for example its publish date) instead.</translation>
    </message>
    <message>
        <source>Amount</source>
        <translation>Amount</translation>
    </message>
    <message>
        <source>minutes</source>
        <translation>minutes</translation>
    </message>
    <message>
        <source>hours</source>
        <translation>hours</translation>
    </message>
    <message>
        <source>days</source>
        <translation>days</translation>
    </message>
    <message>
        <source>Stored as %s.</source>
        <translation>Stored as %s.</translation>
    </message>
    <message>
        <source>Fallback</source>
        <translation>Fallback</translation>
    </message>
    <message>
        <source>Reminder before (duration)</source>
        <translation>Reminder before (duration)</translation>
    </message>
    <message>
        <source>Reminder to</source>
        <translation>Reminder to</translation>
    </message>
    <message>
        <source>Actions</source>
        <translation>Actions</translation>
    </message>
    <message>
        <source>+ Action</source>
        <translation>+ Action</translation>
    </message>
    <message>
        <source>Remove action</source>
        <translation>Remove action</translation>
    </message>
    <message>
        <source>Action as JSON</source>
        <translation>Action as JSON</translation>
    </message>
    <message>
        <source>Not set</source>
        <translation>Not set</translation>
    </message>
    <message>
        <source>Every matching hook</source>
        <translation>Every matching hook</translation>
    </message>
    <message>
        <source>Recipients</source>
        <translation>Recipients</translation>
    </message>
    <message>
        <source>Webhook</source>
        <translation>Webhook</translation>
    </message>
    <message>
        <source>Prompt attribute</source>
        <translation>Prompt attribute</translation>
    </message>
    <message>
        <source>Prompt text</source>
        <translation>Prompt text</translation>
    </message>
    <message>
        <source>No bound class has a text attribute yet: bind a class first, or write the prompt text below.</source>
        <translation>No bound class has a text attribute yet: bind a class first, or write the prompt text below.</translation>
    </message>
    <message>
        <source>This stage has no person transition to link.</source>
        <translation>This stage has no person transition to link.</translation>
    </message>
    <message>
        <source>Transitions</source>
        <translation>Transitions</translation>
    </message>
    <message>
        <source>No bound class has an XML text attribute yet; without a choice the first one of the content class is used.</source>
        <translation>No bound class has an XML text attribute yet; without a choice the first one of the content class is used.</translation>
    </message>
    <message>
        <source>Target attribute</source>
        <translation>Target attribute</translation>
    </message>
    <message>
        <source>Alias</source>
        <translation>Alias</translation>
    </message>
    <message>
        <source>Languages</source>
        <translation>Languages</translation>
    </message>
    <message>
        <source>Mode</source>
        <translation>Mode</translation>
    </message>
    <message>
        <source>This field is not valid JSON.</source>
        <translation>This field is not valid JSON.</translation>
    </message>
    <message>
        <source>Validate</source>
        <translation>Validate</translation>
    </message>
    <message>
        <source>Save as v%d</source>
        <translation>Save as v%d</translation>
    </message>
    <message>
        <source>Publish</source>
        <translation>Publish</translation>
    </message>
    <message>
        <source>Discard</source>
        <translation>Discard</translation>
    </message>
    <message>
        <source>Discard all unsaved changes?</source>
        <translation>Discard all unsaved changes?</translation>
    </message>
    <message>
        <source>Keep editing</source>
        <translation>Keep editing</translation>
    </message>
    <message>
        <source>No findings.</source>
        <translation>No findings.</translation>
    </message>
    <message>
        <source>Findings</source>
        <translation>Findings</translation>
    </message>
    <message>
        <source>Findings: %d</source>
        <translation>Findings: %d</translation>
    </message>
    <message>
        <source>Saved as v%d.</source>
        <translation>Saved as v%d.</translation>
    </message>
    <message>
        <source>Published v%d.</source>
        <translation>Published v%d.</translation>
    </message>
    <message>
        <source>+ Binding</source>
        <translation>+ Binding</translation>
    </message>
    <message>
        <source>Subtree node ID</source>
        <translation>Subtree node ID</translation>
    </message>
    <message>
        <source>Language</source>
        <translation>Language</translation>
    </message>
    <message>
        <source>Priority</source>
        <translation>Priority</translation>
    </message>
    <message>
        <source>Enabled</source>
        <translation>Enabled</translation>
    </message>
    <message>
        <source>Add binding</source>
        <translation>Add binding</translation>
    </message>
    <message>
        <source>Cancel</source>
        <translation>Cancel</translation>
    </message>
    <message>
        <source>Remove binding</source>
        <translation>Remove binding</translation>
    </message>
    <message>
        <source>any class</source>
        <translation>any class</translation>
    </message>
    <message>
        <source>Workflow editor</source>
        <translation>Workflow editor</translation>
    </message>
    <message>
        <source>Start stage</source>
        <translation>Start stage</translation>
    </message>
    <message>
        <source>Share comments with webhooks</source>
        <translation>Share comments with webhooks</translation>
    </message>
    <message>
        <source>Save the workflow first.</source>
        <translation>Save the workflow first.</translation>
    </message>
    <message>
        <source>Choose reviewers</source>
        <translation>Choose reviewers</translation>
    </message>
    <message>
        <source>Edit this version</source>
        <translation>Edit this version</translation>
    </message>
    <message>
        <source>Reviewers (user ids, comma separated; at least %min)</source>
        <translation>Reviewers (user ids, comma separated; at least %min)</translation>
    </message>
    <message>
        <source>Reviewers (tick at least %min)</source>
        <translation>Reviewers (tick at least %min)</translation>
    </message>
    <message>
        <source>Reviewers (tick at least %min, at most %max)</source>
        <translation>Reviewers (tick at least %min, at most %max)</translation>
    </message>
    <message>
        <source>Choose at least %s reviewers.</source>
        <translation>Choose at least %s reviewers.</translation>
    </message>
    <message>
        <source>Choose at most %s reviewers.</source>
        <translation>Choose at most %s reviewers.</translation>
    </message>
    <message>
        <source>Reviewers chosen.</source>
        <translation>Reviewers chosen.</translation>
    </message>
    <message>
        <source>Add comment</source>
        <translation>Add comment</translation>
    </message>
    <message>
        <source>Workflow cancelled.</source>
        <translation>Workflow cancelled.</translation>
    </message>
    <message>
        <source>Cancel this workflow? The version becomes a draft again.</source>
        <translation>Cancel this workflow? The version becomes a draft again.</translation>
    </message>
    <message>
        <source>Cancel workflow</source>
        <translation>Cancel workflow</translation>
    </message>
    <message>
        <source>Keep running</source>
        <translation>Keep running</translation>
    </message>
    <message>
        <source>Comment added.</source>
        <translation>Comment added.</translation>
    </message>
    <message>
        <source>The comment is empty.</source>
        <translation>The comment is empty.</translation>
    </message>
    <message>
        <source>Draft</source>
        <translation>Draft</translation>
    </message>
    <message>
        <source>Waiting</source>
        <translation>Waiting</translation>
    </message>
    <message>
        <source>Published</source>
        <translation>Published</translation>
    </message>
    <message>
        <source>Closed</source>
        <translation>Closed</translation>
    </message>
    <message>
        <source>none</source>
        <translation>none</translation>
    </message>
    <message>
        <source>optional</source>
        <translation>optional</translation>
    </message>
    <message>
        <source>required</source>
        <translation>required</translation>
    </message>
    <message>
        <source>now</source>
        <translation>now</translation>
    </message>
    <message>
        <source>no fallback</source>
        <translation>no fallback</translation>
    </message>
    <message>
        <source>done</source>
        <translation>done</translation>
    </message>
    <message>
        <source>failed</source>
        <translation>failed</translation>
    </message>
    <message>
        <source>Author</source>
        <translation>Author</translation>
    </message>
    <message>
        <source>Owner</source>
        <translation>Owner</translation>
    </message>
    <message>
        <source>Assignees</source>
        <translation>Assignees</translation>
    </message>
    <message>
        <source>Fired by</source>
        <translation>Fired by</translation>
    </message>
    <message>
        <source>The stage needs a job action first.</source>
        <translation>The stage needs a job action first.</translation>
    </message>
    <message>
        <source>Zoom in</source>
        <translation>Zoom in</translation>
    </message>
    <message>
        <source>Zoom out</source>
        <translation>Zoom out</translation>
    </message>
    <message>
        <source>Fit to window</source>
        <translation>Fit to window</translation>
    </message>
    <message>
        <source>Undo</source>
        <translation>Undo</translation>
    </message>
    <message>
        <source>Redo</source>
        <translation>Redo</translation>
    </message>
    <message>
        <source>Overview of the workflow</source>
        <translation>Overview of the workflow</translation>
    </message>
    <message>
        <source>Remove stage</source>
        <translation>Remove stage</translation>
    </message>
    <message>
        <source>Delete selected</source>
        <translation>Delete selected</translation>
    </message>
    <message>
        <source>Ended workflows (%count)</source>
        <translation>Ended workflows (%count)</translation>
    </message>
    <message>
        <source>Finished</source>
        <translation>Finished</translation>
    </message>
    <message>
        <source>Cancelled</source>
        <translation>Cancelled</translation>
    </message>
    <message>
        <source>Content class</source>
        <translation>Content class</translation>
    </message>
    <message>
        <source>Section</source>
        <translation>Section</translation>
    </message>
    <message>
        <source>Any</source>
        <translation>Any</translation>
    </message>
    <message>
        <source>Filter</source>
        <translation>Filter</translation>
    </message>
    <message>
        <source>Leads to</source>
        <translation>Leads to</translation>
    </message>
    <message>
        <source>Not connected</source>
        <translation>Not connected</translation>
    </message>
    <message>
        <source>Delete the stage "%s" and its transitions?</source>
        <translation>Delete the stage "%s" and its transitions?</translation>
    </message>
    <message>
        <source>Delete stage</source>
        <translation>Delete stage</translation>
    </message>
    <message>
        <source>Leave without saving? Unsaved changes are lost.</source>
        <translation>Leave without saving? Unsaved changes are lost.</translation>
    </message>
    <message>
        <source>Leave</source>
        <translation>Leave</translation>
    </message>
    <message>
        <source>Unsaved changes are lost.</source>
        <translation>Unsaved changes are lost.</translation>
    </message>
    <message>
        <source>Blue</source>
        <translation>Blue</translation>
    </message>
    <message>
        <source>Green</source>
        <translation>Green</translation>
    </message>
    <message>
        <source>Amber</source>
        <translation>Amber</translation>
    </message>
    <message>
        <source>Red</source>
        <translation>Red</translation>
    </message>
    <message>
        <source>Purple</source>
        <translation>Purple</translation>
    </message>
    <message>
        <source>Grey</source>
        <translation>Grey</translation>
    </message>
    <message>
        <source>The server answered with HTTP %s.</source>
        <translation>The server answered with HTTP %s.</translation>
    </message>
    <message>
        <source>The server answer could not be read.</source>
        <translation>The server answer could not be read.</translation>
    </message>
    <message>
        <source>The server could not be reached.</source>
        <translation>The server could not be reached.</translation>
    </message>
    <message>
        <source>recorded, not executed</source>
        <translation>recorded, not executed</translation>
    </message>
    <message>
        <source>delivered to tester</source>
        <translation>delivered to tester</translation>
    </message>
    <message>
        <source>preview, not sent</source>
        <translation>preview, not sent</translation>
    </message>
    <message>
        <source>the transition is not in the workflow.</source>
        <translation>the transition is not in the workflow.</translation>
    </message>
    <message>
        <source>the stage is not in the workflow.</source>
        <translation>the stage is not in the workflow.</translation>
    </message>
    <message>
        <source>v%s</source>
        <translation>v%s</translation>
    </message>
    <message>
        <source>Reload</source>
        <translation>Reload</translation>
    </message>
    <message>
        <source>Not a user ID: %s. Enter user IDs separated by commas.</source>
        <translation>Not a user ID: %s. Enter user IDs separated by commas.</translation>
    </message>
    <message>
        <source>Not sent: outward delivery is switched off.</source>
        <translation>Not sent: outward delivery is switched off.</translation>
    </message>
    <message>
        <source>Not sent: suppressed (%reason).</source>
        <translation>Not sent: suppressed (%reason).</translation>
    </message>
    <message>
        <source>Gates</source>
        <translation>Gates</translation>
    </message>
    <message>
        <source>Publishing</source>
        <translation>Publishing</translation>
    </message>
    <message>
        <source>Deleting</source>
        <translation>Deleting</translation>
    </message>
    <message>
        <source>Moving</source>
        <translation>Moving</translation>
    </message>
    <message>
        <source>Hiding</source>
        <translation>Hiding</translation>
    </message>
    <message>
        <source>Removing a location</source>
        <translation>Removing a location</translation>
    </message>
    <message>
        <source>Registering an account</source>
        <translation>Registering an account</translation>
    </message>
    <message>
        <source>A published stage enables the account, a closed stage keeps it disabled.</source>
        <translation>A published stage enables the account, a closed stage keeps it disabled.</translation>
    </message>
    <message>
        <source>For an operation other than publishing, a published stage approves it and a closed stage refuses it.</source>
        <translation>For an operation other than publishing, a published stage approves it and a closed stage refuses it.</translation>
    </message>
    <message>
        <source>gates: %s</source>
        <translation>gates: %s</translation>
    </message>
    <message>
        <source>Starts</source>
        <translation>Starts</translation>
    </message>
    <message>
        <source>When published</source>
        <translation>When published</translation>
    </message>
    <message>
        <source>When the object gets a state</source>
        <translation>When the object gets a state</translation>
    </message>
    <message>
        <source>Choose the state group and the state the rule starts at.</source>
        <translation>Choose the state group and the state the rule starts at.</translation>
    </message>
    <message>
        <source>starts at state %s</source>
        <translation>starts at state %s</translation>
    </message>
    <message>
        <source>Condition</source>
        <translation>Condition</translation>
    </message>
    <message>
        <source>External callback</source>
        <translation>External callback</translation>
    </message>
    <message>
        <source>All translations finished</source>
        <translation>All translations finished</translation>
    </message>
    <message>
        <source>Expires after</source>
        <translation>Expires after</translation>
    </message>
    <message>
        <source>Create a webhook first.</source>
        <translation>Create a webhook first.</translation>
    </message>
    <message>
        <source>No related object of class %class</source>
        <translation>No related object of class %class</translation>
    </message>
    <message>
        <source>No related object</source>
        <translation>No related object</translation>
    </message>
    <message>
        <source>%attribute: empty</source>
        <translation>%attribute: empty</translation>
    </message>
    <message>
        <source>%attribute: alternative text missing</source>
        <translation>%attribute: alternative text missing</translation>
    </message>
    <message>
        <source>%attribute: no related object</source>
        <translation>%attribute: no related object</translation>
    </message>
    <message>
        <source>Conditions</source>
        <translation>Conditions</translation>
    </message>
    <message>
        <source>Add test</source>
        <translation>Add test</translation>
    </message>
    <message>
        <source>Remove test</source>
        <translation>Remove test</translation>
    </message>
    <message>
        <source>Attribute</source>
        <translation>Attribute</translation>
    </message>
    <message>
        <source>Related class</source>
        <translation>Related class</translation>
    </message>
    <message>
        <source>Any class</source>
        <translation>Any class</translation>
    </message>
    <message>
        <source>Attribute is filled</source>
        <translation>Attribute is filled</translation>
    </message>
    <message>
        <source>Image has alternative text</source>
        <translation>Image has alternative text</translation>
    </message>
    <message>
        <source>Attribute has a related object</source>
        <translation>Attribute has a related object</translation>
    </message>
    <message>
        <source>Object has a related object</source>
        <translation>Object has a related object</translation>
    </message>
    <message>
        <source>The attributes come from the bound classes: bind a class to this workflow first.</source>
        <translation>The attributes come from the bound classes: bind a class to this workflow first.</translation>
    </message>
    <message>
        <source>No attribute of the bound classes fits this test.</source>
        <translation>No attribute of the bound classes fits this test.</translation>
    </message>
    <message>
        <source>all translations finished</source>
        <translation>all translations finished</translation>
    </message>
    <message>
        <source>Translations:</source>
        <translation>Translations:</translation>
    </message>
    <message>
        <source>finished</source>
        <translation>finished</translation>
    </message>
    <message>
        <source>in progress in "%stage"</source>
        <translation>in progress in "%stage"</translation>
    </message>
    <message>
        <source>not started</source>
        <translation>not started</translation>
    </message>
    <message>
        <source>Part of the translation round of version %version in "%stage".</source>
        <translation>Part of the translation round of version %version in "%stage".</translation>
    </message>
</context>
<context>
    <name>extension/expworkflow/error</name>
    <message>
        <source>The node was not found.</source>
        <translation>The node was not found.</translation>
    </message>
    <message>
        <source>The path is not a list of transitions.</source>
        <translation>The path is not a list of transitions.</translation>
    </message>
    <message>
        <source>The request failed.</source>
        <translation>The request failed.</translation>
    </message>
    <message>
        <source>The content was not found.</source>
        <translation>The content was not found.</translation>
    </message>
    <message>
        <source>You may not start a workflow here.</source>
        <translation>You may not start a workflow here.</translation>
    </message>
    <message>
        <source>The definition is not a JSON object.</source>
        <translation>The definition is not a JSON object.</translation>
    </message>
    <message>
        <source>That version does not exist or is not a draft.</source>
        <translation>That version does not exist or is not a draft.</translation>
    </message>
    <message>
        <source>The workflow does not exist.</source>
        <translation>The workflow does not exist.</translation>
    </message>
    <message>
        <source>A workflow with the new identifier already exists.</source>
        <translation>A workflow with the new identifier already exists.</translation>
    </message>
    <message>
        <source>The workflow has no published version.</source>
        <translation>The workflow has no published version.</translation>
    </message>
    <message>
        <source>The version could not be archived.</source>
        <translation>The version could not be archived.</translation>
    </message>
    <message>
        <source>Only a draft that no instance uses, and that is not the last version, can be deleted.</source>
        <translation>Only a draft that no instance uses, and that is not the last version, can be deleted.</translation>
    </message>
    <message>
        <source>That version does not exist.</source>
        <translation>That version does not exist.</translation>
    </message>
    <message>
        <source>Some instances could not be moved.</source>
        <translation>Some instances could not be moved.</translation>
    </message>
    <message>
        <source>The binding names no workflow.</source>
        <translation>The binding names no workflow.</translation>
    </message>
    <message>
        <source>The start state is not valid.</source>
        <translation>The start state is not valid.</translation>
    </message>
    <message>
        <source>The binding does not exist.</source>
        <translation>The binding does not exist.</translation>
    </message>
    <message>
        <source>You may not fire this transition.</source>
        <translation>You may not fire this transition.</translation>
    </message>
    <message>
        <source>You may not cancel this workflow.</source>
        <translation>You may not cancel this workflow.</translation>
    </message>
    <message>
        <source>This transition needs a comment.</source>
        <translation>This transition needs a comment.</translation>
    </message>
    <message>
        <source>The workflow has moved on; reload the tab.</source>
        <translation>The workflow has moved on; reload the tab.</translation>
    </message>
    <message>
        <source>Choose more reviewers.</source>
        <translation>Choose more reviewers.</translation>
    </message>
    <message>
        <source>The notification queue is not available; nothing was recorded.</source>
        <translation>The notification queue is not available; nothing was recorded.</translation>
    </message>
    <message>
        <source>Choose fewer reviewers.</source>
        <translation>Choose fewer reviewers.</translation>
    </message>
    <message>
        <source>Only members of the reviewer groups may be chosen.</source>
        <translation>Only members of the reviewer groups may be chosen.</translation>
    </message>
    <message>
        <source>No workflow is bound to this content.</source>
        <translation>No workflow is bound to this content.</translation>
    </message>
    <message>
        <source>A workflow is already running for this version.</source>
        <translation>A workflow is already running for this version.</translation>
    </message>
    <message>
        <source>The transition could not be fired.</source>
        <translation>The transition could not be fired.</translation>
    </message>
    <message>
        <source>The workflow instance was not found.</source>
        <translation>The workflow instance was not found.</translation>
    </message>
    <message>
        <source>The workflow designer only accepts POST requests.</source>
        <translation>The workflow designer only accepts POST requests.</translation>
    </message>
    <message>
        <source>You do not have access to the workflow designer.</source>
        <translation>You do not have access to the workflow designer.</translation>
    </message>
    <message>
        <source>You do not have access to this workflow action.</source>
        <translation>You do not have access to this workflow action.</translation>
    </message>
    <message>
        <source>You may not choose reviewers here.</source>
        <translation>You may not choose reviewers here.</translation>
    </message>
    <message>
        <source>The comment is empty.</source>
        <translation>The comment is empty.</translation>
    </message>
    <message>
        <source>You may not comment here.</source>
        <translation>You may not comment here.</translation>
    </message>
    <message>
        <source>You have already voted for this transition.</source>
        <translation>You have already voted for this transition.</translation>
    </message>
    <message>
        <source>This link has already been used.</source>
        <translation>This link has already been used.</translation>
    </message>
</context>
<context>
    <name>expworkflow/policy</name>
    <message>
        <source>transition</source>
        <translation>Fire a workflow transition</translation>
    </message>
    <message>
        <source>start</source>
        <translation>Start a workflow</translation>
    </message>
    <message>
        <source>Workflow</source>
        <translation>Workflow</translation>
    </message>
    <message>
        <source>Transition</source>
        <translation>Transition</translation>
    </message>
</context>
<context>
    <name>extension/expworkflow/notification</name>
    <message>
        <source>Task waiting for you</source>
        <translation>Task waiting for you</translation>
    </message>
    <message>
        <source>A workflow task waits for you on "%name".</source>
        <translation>A workflow task waits for you on "%name".</translation>
    </message>
    <message>
        <source>A workflow task waits for you.</source>
        <translation>A workflow task waits for you.</translation>
    </message>
    <message>
        <source>A workflow task waits for %count people (instance %instance): %link</source>
        <translation>A workflow task waits for %count people (instance %instance): %link</translation>
    </message>
    <message>
        <source>Registration waiting for approval</source>
        <translation>Registration waiting for approval</translation>
    </message>
    <message>
        <source>A registration waits for your approval.</source>
        <translation>A registration waits for your approval.</translation>
    </message>
    <message>
        <source>A registration waits for approval by %count people (instance %instance): %link</source>
        <translation>A registration waits for approval by %count people (instance %instance): %link</translation>
    </message>
    <message>
        <source>Sent into review</source>
        <translation>Sent into review</translation>
    </message>
    <message>
        <source>In review: %title</source>
        <translation>In review: %title</translation>
    </message>
    <message>
        <source>Workflow timer expired</source>
        <translation>Workflow timer expired</translation>
    </message>
    <message>
        <source>A workflow timer expired on "%name".</source>
        <translation>A workflow timer expired on "%name".</translation>
    </message>
    <message>
        <source>A workflow timer expired.</source>
        <translation>A workflow timer expired.</translation>
    </message>
    <message>
        <source>A workflow timer expired for %count people (instance %instance): %link</source>
        <translation>A workflow timer expired for %count people (instance %instance): %link</translation>
    </message>
    <message>
        <source>Request refused</source>
        <translation>Request refused</translation>
    </message>
    <message>
        <source>Your request "%operation" for "%name" was refused.</source>
        <translation>Your request "%operation" for "%name" was refused.</translation>
    </message>
    <message>
        <source>Your request "%operation" was refused.</source>
        <translation>Your request "%operation" was refused.</translation>
    </message>
    <message>
        <source>A request was refused (process %process, %count objects): %link</source>
        <translation>A request was refused (process %process, %count objects): %link</translation>
    </message>
</context>
<context>
    <name>extension/expworkflow/action</name>
    <message>
        <source>Notify</source>
        <translation>Notify</translation>
    </message>
    <message>
        <source>Hide</source>
        <translation>Hide</translation>
    </message>
    <message>
        <source>Unhide</source>
        <translation>Unhide</translation>
    </message>
    <message>
        <source>Webhook</source>
        <translation>Webhook</translation>
    </message>
    <message>
        <source>AI draft</source>
        <translation>AI draft</translation>
    </message>
    <message>
        <source>Translation check</source>
        <translation>Translation check</translation>
    </message>
    <message>
        <source>Approval mail</source>
        <translation>Approval mail</translation>
    </message>
    <message>
        <source>Send a newsletter</source>
        <translation>Send a newsletter</translation>
    </message>
</context>
</TS>
