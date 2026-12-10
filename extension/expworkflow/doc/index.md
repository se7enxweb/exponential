# expworkflow documentation

Shipped with the kernel since 6.0.15; the version in `extension.xml` and `ezinfo.php` is the kernel's.

- Settings: `[Actions] List[]` in `settings/expworkflow.ini.append.php` lists the eight built-in action names.
- Definition format and validation rules: see "Definition format" below.
- Binding rules and their specificity order: see "Binding" below; the invariants are in `doc/invariants.md`.

## Definition format

A definition is one JSON object (one version of a workflow):

- `identifier`, `name`, `start` (id of the start stage), `stages[]` (`id`, `name`, `kind`: `draft`, `waiting`, `published` or `closed`, optional `edit`: `anyone`, `author`, `assignees` or `nobody`; absent means `anyone`), `transitions[]` (`id`, `from`, `to`, `by`, optional `submit`, `roles`, `comment`, `quorum`, `veto`, `reviewers_may_edit`, `author_selects`, `actions[]`, timer `at`, for `by: callback` `hook` and `expires`, for `by: join` `languages`, and for `by: state` the object `state`, for `by: condition` the object `when`), optional `layout` (editor positions; ignored for validity).
- Ids match `^[a-z][a-z0-9_]{0,29}\z`.
- `by` is `person`, `job`, `timer`, `callback`, `join`, `state` or `condition`. A `join` transition carries `"languages": [ "eng-GB", "fre-FR" ]` (content language locales), at most one per stage, and takes no `roles` or `comment`. A `callback` transition carries `"hook": "<webhook name>"` and `"expires": "P7D"` (ISO 8601 duration, default `P7D`, at most `P90D`) and fires when the external system answers; it takes no `roles` or `comment`. The named webhook must also be subscribed (`events`) to the transitions that enter the callback's `from` stage, or the offer never goes out and the instance waits until it expires. A `state` transition carries `"state": { "group": "<group identifier>", "state": "<state identifier>" }` and fires by itself once the object holds that state; the stage group of the workflow itself is refused (`state_trigger_own_group`). Person options (`roles`, `comment`, `quorum` …) on a `state` transition are not used by the runtime, and a `state` transition needs a queue like a job or timer. When several transitions leaving a stage hold at once, the first in definition order wins.
- A `by: condition` transition carries `"when": { "all": [ <test>, … ] }` and fires by itself once every test holds on the saved version (it needs a queue like a `state` transition). The list is a flat AND of at most `20` tests; `all` is the only combinator. Example:
  `{ "id": "complete", "from": "draft_check", "to": "review", "by": "condition", "when": { "all": [ { "test": "filled", "attribute": "title" }, { "test": "alt_text", "attribute": "image" }, { "test": "relation", "attribute": "authors" }, { "test": "related", "class": "image" } ] } }`
- The tests, read from the version in its initial language:
  - `filled` (`attribute`, any datatype): `ezstring`/`eztext` hold non-blank text; `ezxmltext`/`ezrichtext` hold visible text after stripping tags and whitespace, or an embed element; `ezobjectrelationlist` holds at least one item; `ezimage` holds a stored original image; any other datatype uses `eZContentObjectAttribute::hasContent()`.
  - `alt_text` (`attribute`, only `ezimage`): an image is stored and its alternative text is not blank.
  - `relation` (`attribute`, only `ezobjectrelation` and `ezobjectrelationlist`): the attribute names at least one object.
  - `related` (object-level, optional `class` = class identifier): the version relates to at least one object (of that class), counting every relation kind (common, embed, link, attribute) and outgoing relations only.
  An attribute that is not in the class makes its test fail; the validator reports it for every bound class.
- There is no "or" in a `when`. Express "or" as two transitions with different `when` that lead to the same stage.
- `validate()` reports all findings in one pass and never throws on malformed input.

### Validation findings

`expWorkflowValidator::validate()` returns every finding in one pass; each carries a target (definition, stage or transition id), a message key and parameters. The text comes from the translation context `extension/expworkflow` (source = key, placeholders `%name`).

| Key | Message (eng-GB) |
|---|---|
| `share_notes_invalid` | The option "share_notes" must be true or false. |
| `invalid_identifier` | The identifier "%identifier" is not valid. Use a lowercase letter followed by lowercase letters, digits or underscores, at most 30 characters. |
| `invalid_stage_id` | The stage id "%id" is not valid. Use a lowercase letter followed by lowercase letters, digits or underscores, at most 30 characters. |
| `duplicate_stage_id` | The stage id "%id" is used more than once. |
| `invalid_transition_id` | The transition id "%id" is not valid. Use a lowercase letter followed by lowercase letters, digits or underscores, at most 30 characters. |
| `duplicate_transition_id` | The transition id "%id" is used more than once. |
| `unknown_kind` | The stage kind "%kind" is unknown. |
| `start_missing` | The start stage "%start" does not exist. |
| `start_unset` | No start stage is set. Choose one in the workflow panel. |
| `start_kind` | The start stage must not be of the kind "%kind". |
| `orphan_stage` | The stage "%id" cannot be reached from the start stage. |
| `stage_description_invalid` | The description of stage "%id" must be text of at most 200 characters. |
| `no_published_reachable` | No published stage can be reached from the start stage. |
| `unknown_from_stage` | The transition starts at the stage "%stage", which does not exist. |
| `unknown_to_stage` | The transition leads to the stage "%stage", which does not exist. |
| `to_unset` | The transition is not connected to a target stage yet. |
| `unknown_trigger` | The trigger "%by" is unknown. |
| `submit_not_from_draft` | A submit transition must leave a draft stage, not the stage "%stage". |
| `duplicate_submit` | The draft stage "%stage" has more than one submit transition. |
| `unknown_role` | The role "%role" does not exist. |
| `invalid_comment_mode` | The comment mode "%comment" is not valid. Allowed: %allowed. |
| `waiting_dead_end` | The waiting stage "%id" has no way out. |
| `review_option_not_person` | The options %options are only allowed on a transition triggered by a person. |
| `review_option_not_from_waiting` | The options %options are only allowed on a transition leaving a waiting stage, not the stage "%stage". |
| `invalid_quorum` | The quorum must be an object with an integer "min" of at least 1. |
| `invalid_veto` | The option "veto" must be true or false. |
| `invalid_reviewers_may_edit` | The option "reviewers_may_edit" must be true or false. |
| `invalid_author_selects` | "author_selects" needs a non-empty list "from_groups" and integers "min" and "max" with 1 <= min <= max. |
| `unknown_group` | The user group "%group" does not exist. |
| `multiple_job_actions` | The stage has %count job actions; at most one is allowed. |
| `invalid_job_on` | The job outcome "%on" is not valid. Allowed: %allowed. |
| `job_without_job_action` | The transition reacts to a job, but the stage "%stage" has no job action. |
| `missing_job_path` | The stage has a job action but no transition for the outcomes: %missing. |
| `invalid_timer_at` | The timer needs exactly one of "attribute" and "after" in "at". |
| `invalid_fallback` | The fallback "%fallback" is not valid. Allowed: %allowed. |
| `invalid_duration` | The duration "%after" is not valid. |
| `invalid_remind` | The reminder setting of the timer is not valid. |
| `callback_hook_missing` | The callback transition needs the name of a webhook in "hook". |
| `callback_unknown_hook` | The webhook "%hook" does not exist. |
| `callback_invalid_expiry` | The callback expiry "%expires" is not valid. Use a duration of more than zero and at most 90 days, for example P7D. |
| `callback_person_options` | A callback transition cannot have "roles" or "comment". |
| `join_no_languages` | The join transition needs a list of languages in "languages". |
| `join_unknown_language` | The language "%language" is not a content language. |
| `join_duplicate` | The stage "%stage" already has a join transition. |
| `join_person_options` | A join transition cannot have "roles" or "comment". |
| `unknown_action` | The action "%action" is not known. |
| `timer_attribute_missing` | The class "%class" has no attribute "%attribute" for the timer. |
| `timer_attribute_type` | The attribute "%attribute" of class "%class" is of type "%datatype", not a date or datetime. |
| `queue_missing` | Expqueue is not installed, but this stage or transition runs actions or a timer. |
| `automatic_cycle` | The stages %stages form a loop that only jobs and immediate timers move along; it can run without end. Add a person transition or a timer with a waiting time. |
| `submit_target_draft` | A submit transition must not lead to the draft stage "%stage". |
| `state_trigger_missing` | The transition is triggered by an object state but names no state group and state. |
| `unknown_state_group` | The state group "%group" does not exist. |
| `unknown_state` | The state group "%group" has no state "%state". |
| `state_trigger_own_group` | The transition cannot wait for a state of the workflow's own stage group "%group". |
| `invalid_edit` | The edit rule "%value" is not valid. Use "anyone", "author", "assignees" or "nobody". |
| `edit_assignees_empty` | Only the assignees may edit in this stage, but it has no assignees and no transition lets the author choose reviewers, so nobody could edit. |
| `edit_conflicts_reviewer_edit` | Reviewers cannot edit through a copy while the stage "%stage" lets only "%edit" edit. Use "assignees" or "anyone" for the stage, or switch "Reviewers may edit" off. |
| `condition_missing` | The transition is triggered by a condition but has no tests in "when". |
| `condition_too_many` | The condition has %count tests; at most %max are allowed. |
| `condition_unknown_test` | The condition test "%test" is unknown. |
| `condition_test_invalid` | Condition test %index needs an attribute (or, for "related", an optional class) and nothing else. |
| `condition_attribute_missing` | The class "%class" has no attribute "%attribute" for the condition. |
| `condition_attribute_type` | The test "%test" does not fit the attribute "%attribute" of class "%class" (datatype "%datatype"). |
| `condition_unknown_class` | The class "%class" named by a "related" test does not exist. |
| `action_param_missing` | The action "%action" is missing a required parameter. |
| `notify_no_recipient` | The action "%action" needs at least one recipient in "to". |
| `notify_unknown_recipient` | The action "%action" names a recipient that is not known. |
| `notify_on_needs_waiting_stage` | The action "%action" lists `comment` or `vote` in "on" outside the `on_enter` of a waiting stage. |
| `notify_unknown_on` | The action "%action" has an "on" value that is not supported (allowed: `enter`, `comment`, `vote`, `transition`, `remind`). |
| `approval_mail_not_waiting` | The action "%action" is not in the `on_enter` of a `waiting` stage. |
| `approval_mail_unknown_transition` | The action "%action" names in "transitions" something that is not a person transition leaving this stage, or "transitions" is not a list of ids. |
| `approval_mail_nothing_to_link` | The action "%action" has nothing to link: no person transition leaves this stage. |
| `webhook_unknown_hook` | The action "%action" names a webhook that does not exist. |
| `expai_not_active` | The action "%action" needs the expai extension, which is not active. |
| `expai_no_prompt` | The action "%action" needs "prompt_attribute" or "prompt". |
| `expai_no_target` | The action "%action" finds no text attribute for the draft; set "target_attribute". |
| `newsletter_unavailable` | The newsletter extension is not active in this siteaccess. |
| `newsletter_list_missing` | Choose an existing newsletter list. |
| `newsletter_source_invalid` | Choose the source of the edition: a template or the workflow's content. |
| `newsletter_template_missing` | The template must be an edition of the chosen list. |
| `newsletter_segment_missing` | The segment does not belong to the chosen list. |
| `newsletter_delay_invalid` | The delay must be a whole number of minutes from 0 to 10080. |
| `params_unknown` | The action "%action" takes no parameters (`hide`, `unhide`). |

## Database

`expworkflow` owns twelve tables, all created by `install-schema` (see `INSTALL.md`):

| Table | Holds |
|---|---|
| `expwf_definition` | workflow definitions, one row per identifier and version (`draft`, `published`, `archived`) |
| `expwf_binding` | binding rules: which class, subtree, section and language uses which definition, and for which `operation` (`publish` for every older row) and, in `start_state`, the object state that starts it (`''` for every older row, see "Binding") |
| `expwf_instance` | one running or finished workflow per content object version, with its `operation` (`publish` for every older row) and the kernel parameters of a held change in `operation_args` (JSON), and the round link of a translation child (`parent_id` and `parent_entered`, both `0` for every other instance) |
| `expwf_history` | the transitions an instance has taken |
| `expwf_timer` | due times of timer transitions |
| `expwf_vote` | votes of reviewers on a waiting stage |
| `expwf_reviewer` | the reviewers chosen for a waiting stage |
| `expwf_hook` | outgoing webhooks |
| `expwf_delivery` | delivery attempts of the webhooks, with the outcome (`sent`, `failed`, `off`, `suppressed`) |
| `expwf_outward` | the outward ledger: one row per instance, action and recipient, so nothing is delivered twice |
| `expwf_mail_link` | the approval links used from a mail: one row per instance, stage entry and approver, so a link works once |
| `expwf_callback` | used callback tokens: one row per instance, transition and stage entry |

The shipped schema files (`share/db_schema.dba`, `sql/*/schema.*`) are generated from `expWorkflowSchema`;
`expWorkflowShippedSchemaTest` fails when they are out of date.

## Binding

A binding rule names a definition and says for which content it applies. Qualifiers: class (`*` for any),
subtree, section, language (the initial language of the version). A rule also names the operation it gates: `publish` (the default, also for rows
without a value), `delete`, `move`, `hide`, `removelocation` or `register` (an account registration, used only by the registration gate). A rule matches only facts of its own operation
(`operation`, missing means `publish`), and an unknown operation is refused on save. A rule without a qualifier matches
everything on that axis; a disabled rule never matches. `expWorkflowBindingResolver::select()` picks the
most specific matching rule, `null` means no workflow.

A rule also has a start kind. `start_state` (`<group identifier>/<state identifier>`, default `''`) is empty for a rule that
starts the workflow when a version is published, and names an object state for a rule that starts it when an object gets
that state. The start kind is a filter **before** the specificity order, not a sixth key: a fact carries `startState`
(`''` when absent) and `matches()` compares it first, so a publish rule never matches a state start and the reverse. Ties are
counted only within one start kind. A rule that starts on a state keeps the default operation (`publish`); `check()` warns with
`binding_unknown_state`, and saving a rule is refused with `binding_state_own_group` or `binding_state_with_operation` (see below).

Specificity is lexicographic, compared in this order (one function, `expWorkflowBindingResolver::compare()`):

1. base level: class and subtree, then class, then subtree, then neither
2. subtree depth (deeper wins)
3. number of qualifiers among section and language
4. priority (higher wins)
5. rule id (the older, lower id wins)

A language rule never beats a class and subtree rule: a sum of qualifiers would, which is why the keys are
compared one after the other. Two rules equal in keys 1 to 4 are a tie that only the id decides; `check()` warns about it, counting ties within one operation and start kind only.

`resolve( $rules, $facts, $published )` is `select()` after skipping rules whose definition has no published
version (`$published`: identifiers or a callable), so a draft-only definition never hides a general rule.
`check( $rules, $published )` returns warnings (target type `binding`, target id the rule id) for enabled rules:

| Key | Message (eng-GB) |
|---|---|
| `binding_unpublished_definition` | Rule %rule names the definition "%definition", which has no published version. |
| `binding_tie` | Rules %rule and %other are equally specific; the older rule %rule wins. |
| `binding_operation_invalid` | The operation "%operation" cannot be bound. Allowed: publishing, deleting, moving, hiding, removing a location, registering an account. |
| `binding_unknown_state` | Rule %rule starts on the state "%state", which does not exist. |
| `binding_state_own_group` | A rule cannot start the workflow on a state of its own stage group "%group". |
| `binding_state_with_operation` | A rule that starts on a state cannot also name another operation. |

`expWorkflowBindingStore::listRules()` reads `expwf_binding` ordered by id; `publishedIdentifiers()` reads the
published definitions.


## Actions

An action is one unit of work a transition (`actions`) or a stage (`on_enter`) runs, for example sending a
notification or hiding the object. An action is a class implementing `expWorkflowAction`, with five methods:

- `validate( $params, $definition )` returns a finding message key, or null when the parameters are valid; the
  validator calls it and places the finding at the stage or transition that uses the action.
- `run( $instance, $params )` does the work. It runs in a queue worker, never in a web request.
- `isJob()` is true when the stage waits for the action's result (the instance gets `wait_job`, a watcher
  decides the transition); false when the action is fire and forget.
- `label()` returns the display name, shown in the editor's action list.
- `isOutward()` is true when the action sends something out of the system (a request to another server, a mail, a
  post). `webhook`, `approval_mail` and `newsletter.send` are outward among the shipped actions; `notify`, `hide`,
  `unhide`, `expai.draft` and `expai.translation.check` are not.

The `approval_mail` action (`expWorkflowApprovalMailAction`) is outward and sends mail. It belongs in the `on_enter` of a
`waiting` stage and takes one parameter, `transitions`: a list of ids of person transitions leaving that stage; empty or
missing means all of them. Findings: `approval_mail_not_waiting`, `approval_mail_unknown_transition`,
`approval_mail_nothing_to_link`. The delivery is described in "Approval from the mail".

### Describing parameters for the editor

The workflow editor lists the registered actions and shows fields for the parameters of the chosen one. An action
opts in by also implementing `expWorkflowActionParameters`, one method:

- `parameterFields()` returns rows `array( 'name' => …, 'type' => …, 'options' => … )` (`options` is optional).

Field types: `checkbox` (a list of values), `radio` (one value), `text` (a string) and `tokens` (recipients: the tokens
`author`, `owner` and `assignees` as checkboxes, plus free `user:<id>` and `group:<id>` entries). `options` is a list of values, or the name of a
list the editor knows: `@hooks` (named webhooks), `@textAttributes` (string, text and XML text attributes of the
bound classes), `@xmlAttributes` (the XML text ones only), `@languages` (content languages) and `@stageTransitions` (the person
transitions that leave the stage the action sits in).

The notify action describes its recipients like this:

```php
class expWorkflowNotifyAction implements expWorkflowAction, expWorkflowActionParameters
{
    public function parameterFields()
    {
        return array(
            array( 'name' => 'to', 'type' => 'tokens' ),
        );
    }
    // validate(), run(), isJob(), isOutward(), label() as above
}
```

An entry is shown as fields only when every parameter it carries has a row and a value of the right type, and it has
no keys besides `action` and `params`. Otherwise (a parameter no row names, a wrong type, other keys, an action that
is not registered) it is shown as one row of raw JSON and saved exactly as it was, so opening a definition in the
editor never loses data. For example `notify` describes only `to`: an entry that also carries `on` is shown raw.
A registered action without the interface has no rows; its entry is shown with its label and no fields.
The editor writes the parameters under `params` (`{ "action": "notify", "params": { "to": [ "author" ] } }`); an entry
may also carry them flat (`{ "action": "notify", "to": [ "author" ] }`, the form of older definitions and importers).
Validation and the runtime read both (`expWorkflowActionPlanner::entryParams()`); a key under `params` wins.
A `radio` field always offers an empty choice, and a stored value outside the options stays as an extra option.

### Outward actions

An outward action also implements `expWorkflowOutwardAction`:

- `recipients( $instance, $params )` returns stable recipient keys (`hook:7`, `user:42`, `channel:<id>`, `list:3`);
- `deliver( $instance, $params, $recipient, $mode )` delivers to one recipient and returns an
  `expWorkflowDeliveryResult`; `$mode` is an `expWorkflowDeliveryMode` (`live` or `test`; in `test` nothing but a mail
  to the tester may be written);
- `preview( $instance, $params, $recipient )` returns the payload it would send;
- `sendsMail()` decides how a test run treats it; `repeatSafe()` says whether a delivery whose outcome is unknown
  after a crash may be repeated.

The registry refuses a class whose `isOutward()` is true but that does not implement `expWorkflowOutwardAction`.
Every outward delivery is switched by `expworkflow.ini` `[Outward] Delivery` (`enabled`/`disabled`, shipped
`disabled`).

`expWorkflowActionRegistry` reads the names from `[Actions] List[]` in `expworkflow.ini` and the class of each name
from `[Action_<name>] Class=`. An extension adds an action with its own `expworkflow.ini.append.php`:

```
[Actions]
List[]=myaction

[Action_myaction]
Class=myExtensionAction
```

A listed name without `Class=` validates, is not a job and fails when it runs (`action <name> has no class`). A
`Class=` that is missing or does not implement `expWorkflowAction` makes the registry throw; the validator reports
`unknown_action`, so the definition cannot be published.

The editor shows `label()` of the class, translated: `expWorkflowEditorConfig::forIdentifier()` looks the label of
`[Action_<name>] Class` up in the translation context `extension/expworkflow/action`. An extension adds its label to
that context in its own translation file; a label without a translation is shown as given (`label()` itself keeps
returning the English text).

### webhook

The `webhook` action only queues. It selects the named hook (`hook=<name>`) or, without a name, every enabled hook
matching the transition, and queues one `expworkflow.webhook` job per hook (resource `webhook:<host>`, key
`expwf:{uuid}:{historyId}:hook:{hookId}`, so the same history entry never queues a second job). The job type's
handler returns `hold`: the job stays queued and nothing is sent. Delivery, signing and the delivery log come with
the webhook admin; held jobs are requeued then. An unknown hook name is the finding `webhook_unknown_hook`.


### newsletter.send

The `newsletter.send` action (`expWorkflowNewsletterSendAction`) makes one send of a newsletter edition to one list each
time it runs for an instance. It is outward, `sendsMail()` is true and `repeatSafe()` is false, so it goes through
`expWorkflowOutwardGate` like every outward action. It needs the `cjw_newsletter` extension and talks to it only through
`expWorkflowNewsletterPort` (`expWorkflowCjwNewsletterPort` is the real port); without the extension the action stays
listed and reports `newsletter_unavailable`.

Parameters (all shown as fields in the editor; the values are content object ids or a segment id):

| Parameter | Meaning |
|---|---|
| `list` | the newsletter list (required) |
| `source` | `template` (default; empty means template) or `content` |
| `template` | with `source=template`: an edition of the list; it is copied below the list for each send |
| `add_content` | with `source=template`: add the workflow's content as an article of the copy |
| `segment` | optional: send to this segment of the list instead of the whole list |
| `delay_minutes` | optional: whole minutes from 0 to 10080; the send is scheduled that long after the action ran |

With `source=template` the copy is named after the template and the date. With `source=content` the workflow's own
content must be an edition of the list, and exactly the version the instance ran on is sent. That
version (with `source=template`: the one added by `add_content`, if set) must be published when the send is made: while it is not, the job is tried again after 60 seconds; a version
that was replaced meanwhile, a missing one and a content without a location (for `add_content`) fail the delivery.
The checks that can be made run before the first write. A failure after the copy was made (adding the content, the approval, the send itself) leaves the copy behind as an unsent edition; the delivery is not repeated automatically.

Outward behaviour:

- The only recipient is `list:<id>`. One send per instance, action and list: the ledger never repeats it, also not after
  a crash with an unknown outcome (the history says "unknown outcome, not repeated"). A permanent error from the
  newsletter marks the delivery failed and ends the job without a retry; only a retryable one (version not published
  yet) retries the job.
- With `[Outward] Delivery` disabled, or in a bulk operation, no copy and no send are made and the history says so
  ("not delivered (outward delivery off)", "suppressed by <reason>").
- A test run makes no copy and no send. It sends one test mail of the edition (the template, or the workflow's own
  content) to the tester only, and the preview names the list, edition, segment, the approval mode of the list and the
  scheduled time.

Approval follows the approval mode of the list when the edition is not approved yet:

- no approval: the send is made as is;
- single-step approval: the action requests the inbox approval ("Made by the workflow <name>, stage <stage>.") and the
  send waits for it, as a recurring send does;
- workflow approval: the action records that the workflow approved the edition version ("Approved by the workflow
  <name>, stage <stage>."), because the workflow that runs the action is the approval, and the send goes out.

The send is made as the system user (`[Runtime] SystemUserID`) unless the job names a user. It takes the defaults of the
list (skin, tracking), as a recurring send does. Findings: `newsletter_unavailable`, `newsletter_list_missing`,
`newsletter_source_invalid`, `newsletter_template_missing`, `newsletter_segment_missing`, `newsletter_delay_invalid`.
The action sends to one list; use one entry per list for several.

### Outward deliveries

Bulk operations must not send anything out. A publish that happens inside a bulk path still moves the instance, but
every outward delivery of it is recorded as suppressed (a history entry "suppressed by <reason>" for actions, a delivery row for hooks; no request, no mail).
`expWorkflowBulk::reason()` is asked when an outward job is enqueued; the first match wins:

1. An explicit scope. An importer wraps its publishes in `expWorkflowBulk::during( 'import', function () { … } )`.
   Scopes nest, the innermost reason wins, and the scope closes on exceptions.
2. A kernel frame on the stack, one of three recognised paths: `expContentJobWorker` (`content job`),
   `eZContentObjectPackageHandler::installContentObjects` (`package install`) and
   `Exponential\View\Kernel\Content\Restore` (`restore`). `expWorkflowBulkKernelNamesTest` reads the three kernel
   files and fails when one of the names is renamed.
3. A listed script: the basename of `argv[0]` is in `expworkflow.ini` `[Outward] BulkScripts[]` (shipped
   `ezpm.php`).

The reason is carried in the payload of the outward action job (`suppressed`) and of the hook job, and the gate
answers `suppressed` for it even while `[Outward] Delivery` is `enabled`. A worker that is none of the above has no
reason.

### Known limits

- Kernel paths are recognised by class and method names on the stack, because the kernel has no bulk-operation scope.
  Upstream follow-up: a scope object entered by package install, restore and content jobs; then rule 2 becomes a call
  to it.
- A hook job queued by a `webhook` action inside the worker does not inherit the `suppressed` reason of the action job.
- Hook subscriptions record a suppressed delivery only in `expwf_delivery`, without a history entry.

### Notification events (`on`)

The `notify` action takes `on`, a list of the events it reacts to. Four values exist:

| Value | When the notification is sent | Default |
|---|---|---|
| `enter` | the instance enters the stage | in `on_enter` |
| `transition` | a transition leaves the stage | in a transition's `actions` |
| `vote` | a reviewer's vote is recorded (waiting stage only) | none |
| `comment` | a comment is added on the Workflow tab (waiting stage only) | none |

`vote` and `comment` are valid only in the `on_enter` of a `waiting` stage (`notify_on_needs_waiting_stage`). The text
names the acting user; for a vote also the transition and the count (`notify_event_vote`: "%user voted for
"%transition" (%votes of %needed)."), for a comment the comment (`notify_event_comment`). `remind` is set by the timer
planner, not by an author.

## Webhooks

A hook (`expwf_hook`) is a receiver address, a secret reference and a list of events. When a transition matches, one
`expworkflow.webhook` job is queued per hook and history entry and the queue job delivers it; the `webhook` action
(see "Actions") uses the same path.

### Events

`events` is a JSON list of objects. Four shapes exist:

| Entry | Matches |
|---|---|
| `{"definition":"news_article","transition":"approve"}` | that transition of that definition |
| `{"definition":"news_article","stage":"published"}` | entering that stage by any transition |
| `{"definition":"news_article"}` | every transition of the definition |
| `{"definition":"*"}` | every transition of every definition |

A transition id and a stage id may be equal, so the key says which. On save the definition must exist and the id
must exist in its latest published version (only a warning when it exists in a draft).

### Site events

Besides workflow transitions a hook can subscribe to site events: things another extension reports with
`expWorkflowSiteEvents::emit( $event, $scope, array $data, $key )` (for example a subscription in a newsletter). An
entry has the shape `{"event":"name","scope":"id"}`; `scope` is optional and, when set, a non-empty text of at most
100 characters. A hook with no scope gets every report of that event, a hook with a scope only the reports with the
same scope (string comparison). An unknown name is the finding `hook_event_unknown_event`, a bad scope
`hook_event_scope_invalid`. An entry never mixes `event` with `definition`.

The newsletter extension is an example: it registers `newsletter.subscribed`, `newsletter.confirmed`,
`newsletter.unsubscribed` and `newsletter.bounced` with the list id as scope (`cjw_newsletter/doc/subscriber-events.md`).

An extension registers its events in `expworkflow.ini`:

    [SiteEvents]
    List[]=newsletter.subscribed

    [SiteEvent_newsletter.subscribed]
    Label=Newsletter: subscribed
    Scope=list
    Sample={"list":{"id":1}}

The name needs a dot and lower-case letters, digits and `_`. `Label` and `Scope` (the word for what the scope value
is) are shown as a help list under the events field of the hook form; `Sample` is the JSON the test button merges into
its request.

**Test button and log.** For a hook whose entries are all site events the test button sends `{ "event": <first event>,
"test": true, "version": 1 }` merged with the registered `Sample` of that event, with the event as
`X-Expworkflow-Event` header; a `payload_tpl` does not apply. A hook with a transition entry keeps the transition
sample. The delivery log has an "Event" column: the event name for a site event delivery (`expwf_delivery.event`),
"Transition" for a transition delivery. Upgrade: run `install-schema.php -s <siteaccess>` after the update to add the column.

**Template rule.** A site event has no placeholder set, so a hook with a `payload_tpl` and a site event entry is
refused (`hook_tpl_site_event`); such a hook sends the default JSON body.

**Outward rules.** A site event delivery is a normal `expworkflow.webhook` job: the delivery switch
`[Outward] Delivery`, the signature, the address rules and the retries apply as for a transition. With the switch off
the delivery row is `off`; the row carries the event name.

### Payload

The body is a snapshot taken when the job is queued, as JSON: instance uuid, definition identifier and version,
transition, from and to stage, `fired_by`, user id, object id, version, language, the time of the history entry and
`delivery` (the job uuid). The note is part of it **only** when the definition has the top-level boolean
`share_notes: true` (default `false`; a non-boolean value is the finding `share_notes_invalid`).

**`callbacks`.** When the instance is in the stage the event entered and that stage has callback transitions naming
this hook, the body carries `callbacks`, a list of `{ "transition", "url", "token", "expires_at" }` (unix time): where
to answer, which transition, the token to return and when it stops being accepted. The block is computed per send
(the token is never stored in the queue), is the same on every retry, and is left out when callbacks are not enabled
(`[Callback] Enabled`), `TokenKeyRef` does not resolve, `BaseURL` is empty, the key equals this hook's secret (logged),
or the instance has left the stage meanwhile.

A hook may have a `payload_tpl`, a text with placeholders. Each placeholder is replaced by the JSON encoding of its
value, and the result must be valid JSON (checked on save with sample values):

| Placeholder | Value |
|---|---|
| `{{instance}}` | instance uuid |
| `{{definition}}` | definition identifier |
| `{{definition_version}}` | definition version |
| `{{transition}}` | transition id |
| `{{from}}` | stage left |
| `{{to}}` | stage entered |
| `{{fired_by}}` | who fired the transition |
| `{{user_id}}` | user id |
| `{{object_id}}` | content object id |
| `{{version}}` | object version |
| `{{language}}` | language code |
| `{{time}}` | time of the history entry |
| `{{note}}` | the note, or `null` when notes are not shared |
| `{{callbacks}}` | the list of callback offers described above, or `null` without offers |
| `{{delivery}}` | the job uuid |

Placeholders reach nothing but the event; no template engine runs.

### Headers and signature

| Header | Value |
|---|---|
| `Content-Type` | `application/json` |
| `User-Agent` | `Exponential-expworkflow` |
| `X-Expworkflow-Signature` | `sha256=<hex HMAC-SHA-256 of the body with the secret>`, the body exactly as sent |
| `X-Expworkflow-Delivery` | the job uuid, stable over retries (de-duplicate on it) |
| `X-Expworkflow-Event` | `<definition>/<transition>` |

A receiver verifies the signature over the raw body and compares in constant time:

    $body = file_get_contents( 'php://input' );
    $expected = 'sha256=' . hash_hmac( 'sha256', $body, $secret );
    if ( !hash_equals( $expected, $_SERVER['HTTP_X_EXPWORKFLOW_SIGNATURE'] ?? '' ) )
    {
        http_response_code( 401 );
        exit;
    }

The secret is named by `secret_ref`; see INSTALL.md. A secret that does not resolve fails the delivery
("secret <ref> is not configured"); nothing is ever sent unsigned. The secret is masked (`***`) in logs.

An `env:<VAR>` reference reads only variables whose name starts with `[Webhook] SecretEnvPrefix` (default `EXPWF_`)
and is longer than the prefix; the comparison is case-sensitive, and an empty prefix switches `env:` off. Saving a
hook with another `env:` name is refused with the error `hook_secret_env_not_allowed` on the secret field; a stored
hook with such a name does not resolve and fails its delivery without sending.

A hook may not use the reference of the mail link key (`[MailApproval] LinkKeyRef`): a hook signs a payload its
author chooses, and the key that signs approval links signs nothing else. Saving such a hook is refused with the
error `hook_secret_reserved` on the secret field.

### Address rules

Checked on save and again before every send:

- `https` with a host, no user or password in the URL, any port; or `http` only when the host resolves to a loopback
  address and `[Webhook] AllowLoopbackHttp=enabled` (default `disabled`).
- The resolved addresses must be public, unless the host is listed in `[Webhook] PrivateHosts[]` (an intranet
  receiver allowed by name). Loopback counts as private, except in the `http` case above.
- Also refused, unless the host is listed in `[Webhook] PrivateHosts[]`: the shared, special-purpose, benchmarking and
  translation ranges `100.64.0.0/10`, `192.0.0.0/24`, `198.18.0.0/15`, `64:ff9b::/96` and `2002::/16` (also as IPv4-mapped
  IPv6 addresses), which PHP's private/reserved check lets through.
- Redirects are never followed; a 3xx answer is a failed attempt.

Other settings: `[Webhook] Timeout` (seconds, default 10), `KeepDeliveryDays` (delivery rows older than this are
deleted by the cron part, default 30).

### Retries

Every attempt writes one delivery row (attempt, status code, the first 2 KB of the response; the error text on a
transport error). A 2xx answer finishes the job. Anything else is retried with the queue's backoff; after
`MaxAttempts` (6) the job lands in the dead letters. A deleted or disabled hook ends the job without a request.

## Translations

The source language never waits for its translations: a German article passes the gate and is published, and
expai's translation sync then writes the English and French versions as drafts. expai writes them with
`expAiDiff::writeDraft()` and never publishes them, and it emits no event afterwards. So a draft does not reach the
gate by itself, and the gate cannot see it until someone sends it for publishing.

How the drafts reach the gate:

1. The action `expai.translation.check` (on the stage that publishes the source) waits until the source version is
   published, then asks expai to translate into each target language (default: the object's other languages; a
   language whose translation job is still active is skipped; one failing language does not fail the others).
2. expai writes each translation as a draft and logs it in `expai_draft_log` with source `translation`.
3. The fourth step of the cron part `expworkflow` ("translation drafts") reads the new rows of `expai_draft_log`
   above a watermark (`ezsite_data` key `expwf_translation_draft_id`), at most `CronSweepLimit` per run. For each
   draft that has no running instance and whose language and class resolve to a definition through a binding, it
   sends the draft for publishing as its creator. The gate then starts the instance, so the translation waits in its
   review stage (for example "Review") while the source stays published.

On the first run the watermark starts at the newest row of `expai_draft_log`: drafts that existed before are not published retroactively. A draft is only sent for publishing while the gate is wired into content/publish (otherwise it would go live unreviewed; the step logs an error). If the publish itself fails, the step ends for this run and retries the same row next run.

A draft without a matching binding is left alone: nothing is published unreviewed. The watermark moves past every row the step looked at, so a binding added later does not apply to drafts it already passed. A binding is therefore needed for
each target language (or for all languages of the class). One trigger per class is recommended, so a translation
does not start a second workflow next to the one of the source. A translation a person publishes directly passes
the gate like any other version.

`expai.draft` is the other expai action: it fills a target attribute of the draft an instance runs for. Its answer is
applied by the applier registered as `Appliers[expworkflow_draft]` in `expai.ini` (`[QueueSettings]`), which
`settings/expai.ini.append.php` of this extension adds; it is read only when expai is active, and both actions
report `expai_not_active` otherwise.

### The round of a join stage

A stage with a `join` transition makes the source instance wait for a round of translations. When the stage is
entered, every translation instance started for the same object in one of the join's languages becomes a child of
the source (`parent_id`, `parent_entered`); a child of an earlier entry does not count. The join fires once every
language has a child that is finished: a cancelled or still running child does not count, several children of one
language are fine, and a child that ended in a closed stage counts as finished. When a child finishes, the queue job
`expworkflow.join` checks the round; if that job is lost, the cron part `expworkflow` finds the round itself (step
"joined": running instances with a finished child of their current entry) and fires it when it is complete.

The action `expai.translation.check` on such a stage translates into the languages of the join when its parameter
`languages` is not set, so the list is written once. Stages without a join keep the default (the object's other
languages).

Give the stage a second way out. The join only adds one: a language whose translation is never finished, or whose
instance is cancelled, keeps the source waiting. Add a person transition ("Complete without all translations") or a
timer transition next to the join.

Known limit: the cron step that finds lost rounds takes candidates in a fixed order, up to the sweep limit
(`CronSweepLimit`) per run. With more incomplete rounds than that limit, those at the head of the queue are looked at every
run and later ones wait; the `expworkflow.join` job is the normal path and is not affected.

## Runtime and gate

A running instance (`expwf_instance`) sits in one stage of its definition. Stage kinds: `draft` (the author
edits; a `submit` transition sends the version on), `waiting` (reviewers vote, or a job, timer or object state moves the stage on),
`published` and `closed` (final; the version may be published). There is no stage kind `job`: a job is an action in
the `on_enter` of a stage of any kind, and its outcome picks a `job` transition (`on: done` or `failed`).

The publish gate is a workflow event of the kernel's publish operation. `expWorkflowGateDecision::decide()`
maps the situation to one outcome; for `start`, `submit` and `rebase` the gate performs the action and decides again on
the new state.

| Situation | Outcome |
|---|---|
| no instance, no matching binding | `accept` |
| no instance, binding matches | `start`, then decide again |
| running, stage `draft`, a new "Send for publishing" | `submit`, then decide again |
| running, stage `draft`, same process again (cron re-run after a send-back) | `cancel_to_draft` |
| running, stage `draft` without a `submit` transition, left by a job, timer, object state or condition | `cancel_to_draft`, history note `awaits_automatic_step` (the version is published when the workflow reaches its `published` stage) |
| running, stage `draft` without a `submit` transition and without a job, timer, object state or condition transition | `cancel_to_draft`, history note `submit_not_available` |
| no instance of its own, and the version is the `edit_version` copy of a running instance (a reviewer's edit) | `rebase`: the instance follows this version, every vote is cleared, history note `reviewer_edit v<old>→v<new>`, then decide again |
| no instance of its own, and a reviewer's edit took the place of this version (the old pending version's cron re-run) | `cancel_superseded`: the old version is archived, the process is cancelled |
| a running instance of the object, other than the one following this version or its `edit_version` copy, sits in a stage whose `edit` rule excludes the publishing user (never the workflow system user; also not the cron re-run of the version's own deferred process; other running instances, e.g. a parent or translation, are checked again; the lock covers the object in every language, so a translator is refused while a parent-language stage excludes them, as at `content/edit/access`) | `cancel_to_draft`, history note `edit_locked:<stage>` on that instance; checked first, only the cancelled-process row before it |
| running, stage `waiting` or `job` | `defer` |
| stage `published` or `closed` | `accept` |
| the process belongs to a cancelled instance (its process id, or a cancelled instance of the same version cancelled after the process was created) | `cancel_to_draft` |
| finished instance in another kind, or unknown kind | `cancel_to_draft`, note `unexpected_situation` |

`defer` stores the process id on the instance and leaves the publish to the cron run: after the last
transition into `published` the version goes live only when the workflow cron part runs again, so the
publish latency is the cron interval. When no kernel process waits for the version (the gate cancelled the publish
earlier, for example `awaits_automatic_step` on a first publish whose start stage is moved on by a job, timer or object state, or the
instance was moved by a fire outside the publish), the publish step of the cron part `expworkflow`
(`expWorkflowStagePublisher`) runs the publish operation for it as the version's creator; the gate accepts it because
the stage is `published`. It skips a version that a kernel process holds and a version older than the object's
published one. `cancel_to_draft` sets the version back to draft, as the kernel's
approval workflow does.

An error while the gate starts the workflow or fires the submit (an action that is not configured, a queue that is
down) does not abort the publish: it is logged, an existing instance gets the history note `gate_error`, and the
outcome is `cancel_to_draft`. A sent-back draft sent again after a cancel starts a new instance: its new process is
younger than the cancel.

### Pages in preparation

A page the assistant of expai writes is published hidden: its object carries the remote id prefix `expai-page-`, expai
stores the site data row `expai-page-prepared-<object id>` with that remote id, and its node is hidden (`is_hidden`);
containers and entries are published below it. The site data row is the proof: a remote id can be set through other
interfaces (the services, imports, tools), so an object with the prefix but without the row is not a page in
preparation and is gated as any other. Settings in `expworkflow.ini [PublishGate]`:

- `PassHiddenPreparation=enabled`: a publication passes the gate (`accept`, no instance) when every location it has
  or gets lies in the subtree of such a hidden page (the page node included; for the page's first publication its new
  location is hidden and its object has the prefix). A second, visible location is enough to be gated as before; so
  is a publication below a hidden node without the prefix, or below the page once it is visible.
- `ReviewRelease=enabled`: the gate is also an event of `content/hide/before` (trigger `pre_hide`). Showing such a page
  runs the binding for the page and its published version, as for a publication: `start`, `submit`, `defer`. The
  operation is held until the workflow reaches `published` and the kernel's `workflow.php` cron run resumes it; then
  the subtree is shown and the kernel event `content/hide` lets explayouts publish the page's layout. A send-back
  (`cancel_to_draft`) cancels the held operation: the page stays hidden, its published version is not touched, and the
  history holds the reviewer's comment. A later show is reviewed again (the editor's next release submits the
  instance again); an instance finished by an earlier release does not count for a new one. Hiding, and showing any
  other node, pass.
- A page counts as in preparation by its proof row alone, so changing its remote id changes nothing. A publication
  passes only when every page in preparation above its locations is bound to a workflow (an unbound page is shown
  without a review).
- Nothing passes unless both are enabled, `content_hide` is in `workflow.ini [OperationSettings]
  AvailableOperationList[]` (set by this extension) and the gate is in the `content/hide/before` workflow
  (`install-gate`): otherwise the tree would go live unreviewed.
- A second release while the first is held starts nothing new: the kernel resumes the stored operation and its
  process (one process per node), the gate decides again on the same instance.
- The review covers the hide operation (`content/hide`). The ways that show a node without that operation ask the
  kernel filter `content/show` first: the edit form (`FutureNodeHiddenState_<parent>=visible`) and the content job
  `reveal`. This extension's listener (`expWorkflowPreparation::mayShow()`, `site.ini [Event] Listeners[]`) keeps a
  page in preparation hidden there while `ReviewRelease` is enabled; the workflow actions `hide`/`unhide` refuse in the
  same way. `[Event] Listeners[]` is attached to web requests only, and a command reads no extension settings: for the
  content job worker add `[RunnableSettings] Listeners[]=content/show@expWorkflowPreparation::mayShow` to
  `settings/override/site.ini.append.php`. The same holds for the filter `content/relocate`
  (`expWorkflowPreparation::mayRelocate()`), asked by moving a node and by adding a location: content that passed below a
  page in preparation cannot leave the page before the release. Not covered: the moderation and review-hold actions of the kernel
  (`changeHideStatus()` without the operation; they raise `content/hide`) and a direct
  `eZContentObjectTreeNode::unhideSubTree()` in other code.

### Concurrency and failure handling

- A due timer or a finished job whose fire loses to a concurrent change of the instance (a vote, a reviewer edit, a
  move to a newer definition version) reloads the instance and fires again, up to three times, then asks the queue to
  retry. The timer row is ended and the wait for the job cleared only when the instance left the stage, ended, or no
  longer waits for that timer or job.
- The vote that reaches a quorum and whose move then fails can be repeated by the same reviewer: the repeat completes
  the move. Below the quorum a repeat is refused `already_voted`. No vote is recorded for a transition whose target
  stage does not exist.
- A person transition fired from a page older than the current review round (the stage was entered again, or a
  reviewer's edit took over) is refused `outdated`.
- Every queued action job carries the stage and entry time it was queued for; a worker skips it (`instance moved on`)
  when the instance was cancelled or left that stage. The actions of the stage that finished the workflow still run.
- Values outside the stage machine (publish process, wait job, reviewer copy, definition version, review round) are
  written by name, never from a whole stale copy of the instance.
- A reviewer copy that is gone (deleted or archived) no longer blocks other reviewers; a draft or pending copy still does.
- On MySQL, starts of the same content version take a named lock (`expwf_start_<object>_<version>`, 10 s), so only one
  instance runs its stage entry. The timer handler locks the instance row before its timer row, as transitions do.

Limitation: object states are per object, instances per version. Two running instances on two versions of
one object both set the object's state; it shows the stage entered last. The same holds for state rules, in both
directions: a `by: state` transition and a state start look at the states of the **object**, not at a version or a
language. A state start uses the object's current version and never re-publishes a published one.

### Starting and moving on by object state

A binding rule with a start state (see "Binding") starts its workflow when an editor assigns that state. A stage
with a `by: state` transition leaves it as soon as the object holds the state. Both run in the job
`expworkflow.check`, never in the request that assigned the state; they need queue workers.

- **Level semantics.** A `by: state` transition fires whenever its fact holds while the instance sits in the stage:
  a state held on entry or assigned later fires, not only a change observed after entry. When several transitions
  leave one stage, the first in definition order whose state the object holds wins. A lost job therefore does not
  strand an instance; the next check fires.
- **State start.** The assigned states are tried in the order given; the rule is resolved among rules with that start
  state, using the facts of the object's current version. An instance already running for that version and a state
  without a rule end silently. A started instance gets the history entry `state_start:<group>/<state>` (fired by
  `state`, from and to the start stage, user the one who assigned the state). The assigner needs no
  `expworkflow/start` right: the administrator bound the rule.
- **Moving on.** The job fires the transition as the system user (`[Runtime] SystemUserID`) with `by` of the
  transition. A job for an instance that is no longer running, or whose stage or entry time differ, does nothing.
  A concurrent change makes the fire stale; after up to three attempts it is a no-op; the next event, stage entry or sweep checks again.
- **Triggers of the check.** Entering a stage that has a `by: state` or `by: condition` transition queues one check for the instance
  (key `expwf:check:<instance id>:<stage>:<entered>`, one per entry). Assigning a state queues one job for the object:
  the starts first, then one evaluation for every running instance of the object. The listener of `content/state/assign`
  only queues the job; it never throws into the kernel (a failure is logged as an error) and never starts or fires itself, and it queues nothing when no rule has the
  state as start state and no instance of the object runs. Without expqueue it logs a warning: starts are lost, moves
  are caught by the sweep.
- **Sweep.** The cron part evaluates running instances in stages with a `by: state` or `by: condition` transition as the step
  "checks" (counted as `checked`), after the timer and watcher steps, within the remaining `CronSweepLimit`, rotating
  by instance id after a watermark. It is the backstop for a lost event or job. A check that keeps failing gets
  `sweep_gave_up check:<stage>` after `SweepMaxAttempts`; a later entry of the stage tries again.

### Checks after a save and after a rebase

A stage with a `by: condition` transition is evaluated by the same job as a state transition, `expworkflow.check`, and
with the same level semantics: a condition that holds on entry or later fires. Two more events queue that check.

- **Save check.** When a version is stored (kernel notification `content/cache/version`), the listener
  `expWorkflowConditionSaveListener` queues one check if an instance runs on exactly that object and version and its
  stage has a condition transition. The key is `expwf:save:<instance id>:<version>:<time>`, so a later save in another
  second is checked again. The listener never fires and never throws into the kernel; without expqueue it does
  nothing and the sweep still checks.
- **Rebase check.** When a reviewer's edit copy is rebased onto a new version, one check of the instance is queued
  after the rebase commits (key `expwf:check:<instance uuid>:<stage>:v<new version>`), so a copy that is already
  complete moves on.
- **Which version, which language.** The check reads the facts of the version the instance is bound to (`obj_version`),
  not the published one, and only the initial language of that version. Other languages are not looked at.
- **Backstop.** If the event or the job is lost, the sweep step "checks" fires the transition later (cron latency).

### Job types and the cron part

The runtime uses four expqueue job types, all of class `editorial` (registered in `settings/expqueue.ini.append.php`):
`expworkflow.action` (runs one action), `expworkflow.watch` (waits for the job of a `job` stage and fires its
`done`/`failed` transition) and `expworkflow.timer` (fires a due timer row or sends its reminder). A fourth, `expworkflow.check`, evaluates the object
states of one instance or of one object (see "Starting and moving on by object state"). They need expqueue
workers: the expqueue cron part (`php runcronjobs.php -s <siteaccess> -q expqueue`) or `extension/expqueue/bin/php/work.php`
(also as a service); without any worker nothing beyond the gate runs.

The cron part `expworkflow` (`cronjobs/expworkflow.php`) is the safety net: it fires overdue timers whose job is
lost, hands lost watchers to the watcher logic, recomputes timers whose attribute date moved and checks instances waiting for an object state. It exits early,
printing why, when the tables or expqueue are missing. `[Runtime] CronSweepLimit` caps the rows per run and
`SweepGrace` is how long a job may be late before the sweep acts. See `INSTALL.md` for the crontab line.

A timer or watcher the sweep hands over and that fails (the handler answers retry or fail) gets a history note
`sweep_failed timer:<row>|job:<uuid> <error class>` (the message goes to the error log, not the history; only these system notes count, never a comment). After `[Runtime] SweepMaxAttempts` failures (default 5) for the same
timer or job the sweep gives up: the timer row is cancelled, or the wait for the job is cleared, and the note
`sweep_gave_up …` says so; the instance waits in its stage for a person (or a cancel). `0` keeps trying without limit.
The content tab words both notes.

The cron part also publishes the version of an instance in a `published` stage that no kernel process waits for. It
reads the candidates in pages, so instances in other stages with unpublished versions never hide one.

## Version approval for other extensions

Another extension can ask, read-only, whether the workflow has approved one content version, for example to hold a
newsletter send until it has. The call changes nothing:

```php
$answer = expWorkflowVersionApproval::forVersion( $objectId, $version );
// array( 'state' => 'approved', 'workflow' => 'Edition review', 'stage' => 'Live', 'instance' => '<uuid>' )
```

`workflow`, `stage` and `instance` are empty when the version has no instance. `state` is one of five values:

- `none`: the version has no instance.
- `running`: the instance runs and has not reached a published stage (a waiting or review stage, for example).
- `approved`: the instance reached a published stage, running or finished, or finished in a closed stage after it had
  passed a published one.
- `closed`: the instance finished without ever passing a published stage.
- `cancelled`: every instance of the version was cancelled.

The order decides: the running instance first, then the newest finished instance, then a cancelled one among the
object's last 50 ended instances, else `none`. So a restart after a cancel counts by the new instance. A definition
that cannot be read gives `running` with an empty stage, which holds the caller back.

## Change gates

A rule bound to `delete`, `move`, `hide` or `removelocation` (see "Binding") holds that change of content until a
workflow approves it. The gate is the kernel workflow event `expworkflowchangegate` (`expWorkflowChangeGateType`),
installed per operation as a `before` trigger of `content/<operation>`; without the trigger, rules of these operations
do nothing. It reads the process, builds the facts per affected object and lets
`expWorkflowChangeGateDecision::decide()` map them to one outcome. The publish gate is not changed: it has its own
table, because its situations (submit, rebase, cancel to draft) do not exist here.

A change gate reads a stage differently from the publish gate: `published` means the change is **approved**, `closed`
means it is **refused**. A definition bound to both publish and delete therefore reads `closed` as "publish allowed" for
the version and as "deletion refused" for the delete.

| Situation (per object) | Outcome |
|---|---|
| the process belongs to a cancelled instance, or the instance is cancelled | `cancel` |
| hide request on a node that is hidden (a reveal) | `accept` |
| no instance, no matching rule | `accept` |
| no instance, a rule matches, another instance of this operation runs for the object | `cancel`, history note `already_held` on that instance |
| no instance, a rule matches | `start`, then decide again |
| running, stage kind `draft`, `waiting` or `job` | `defer` |
| stage kind `published`, the preconditions hold | `accept` |
| stage kind `published`, a precondition fails | `cancel`, note `no_longer_applies` |
| stage kind `closed` | `cancel` |
| anything else | `cancel`, note `unexpected_situation` |

`start` is performed by the gate, which then decides again. An instance started by the gate runs as the requesting user.
Its operation and arguments (`operation`, `operation_args`) are stored on the instance, together with the kernel
process id, so the cron re-run finds it.

**Preconditions** are checked when the stage is `published`, because the operation runs one workflow cron interval
after the approval: every named node still exists; for `hide` the node is still visible (otherwise the resumed toggle
would reveal it); for `move` the new parent still exists. If one fails, the request is cancelled with
`no_longer_applies`, so nothing unexpected happens later.

**Node lists.** Facts per object are the class, the section, the object's initial language and the path of the node the
request names; for `move` also the path of the new parent, so moving content into a bound subtree is held as well as
moving it out of one. `delete` and `removelocation` name a list of nodes: the gate groups it by object and decides per
object, with one instance each. The request's outcome is `combine()`: any `cancel` cancels the request (the other
running instances of the process are cancelled with the note `request_refused`), otherwise any `defer` defers,
otherwise `accept`. The kernel result is `statusName()`: `accepted`, `deferred` or `cancelled`.

**Subtree limit.** The kernel deletes a subtree as one request, and only the rule of the subtree's root decides; the
children are not checked one by one. Bind the rule so that it matches the root you want to protect.

**Errors.** An exception that reaches the gate is logged, the instances of the process get the note `gate_error`,
and the request is cancelled. A failure while starting a workflow, or a named node that cannot be read on the first
run, also cancels the request and is logged without a note.

**Known limits.** The kernel's process key has no user, so a second identical request by **any** editor enters the
held process again instead of getting `already_held`; if the instance is already approved, that request carries the
operation out at once. `already_held` appears for a different request, for example an overlapping node list. `hide` and
`reveal` share the process key, so a reveal on a node with a held hide re-enters the held process and is deferred.
Moving or hiding a parent whose class is not bound also moves or hides bound children, and `removelocation` of a node
with children is not checked per child (see the subtree limit). A requester without the `expworkflow/cancel` policy
cannot withdraw a held change; an administrator can. After approval the cron run carries the operation out as the
requesting user, so the kernel's own remove right still decides.

**Background callers.** Content jobs, the GraphQL writer and the MCP write tool get the kernel's status for a held
operation. The content jobs fail the batch with "A workflow on content/<operation> stopped the remove (status ...)";
their wording is unchanged. The admin views of the kernel stay as they are: a held deletion looks like a deletion that
did nothing, and the Workflow tab and the inbox say what is held.

## Registration approval

A rule bound to `register` (see "Binding") holds a new account until a workflow approves it. The gate is the kernel
workflow event `expworkflowaccountgate` (`expWorkflowAccountGateType`), a `before` trigger of both `user/register` and
`user/activation`; without the triggers, rules of this operation do nothing. The decision is
`expWorkflowAccountGateDecision::decide()`, pure arrays, mapped by `statusName()` to `accepted` (for `accept` and
`disable_and_accept`) or `cancelled` (for `refuse`). `start` is performed by the gate, which then decides again.

A stage reads like in the change gates: `published` means the account is **approved**, `closed` means it is
**refused**. The instance is started on the user object's current version with the operation `register` and the
argument `user_id`.

| Trigger | Situation | Outcome |
|---|---|---|
| activation | the request disables the account (`is_enabled` false) | `accept` |
| either | the newest instance of the user is cancelled | `refuse`, note `registration_refused` |
| either | no instance, no matching rule | `accept` |
| either | no instance, a rule matches | `start`, then decide again |
| register | an instance exists, the account is enabled | `disable_and_accept` |
| register | an instance exists, the account is disabled | `accept` |
| activation (enable) | stage kind `draft`, `waiting` or `job` | `refuse`, note `awaits_approval` |
| activation (enable) | stage kind `published` | `accept` |
| activation (enable) | stage kind `closed` | `refuse`, note `registration_refused` |
| activation (enable) | an unknown stage kind | `refuse`, note `unexpected_situation` |
| neither register nor activation | an unknown trigger (checked first, before every row above) | `refuse`, note `unexpected_situation` |

`disable_and_accept` disables the account (`eZUserSetting`, `is_enabled` 0) **without** an account key, so the kernel
reads the registration as waiting for an administrator, not for an e-mail. A refusal returns the kernel status
`cancelled`: that activation is dropped, the account key and the halted `user/register` stay, and the activation view
shows its pending page. Disabling is never refused. A refused registration stays refused: no second instance is
started even if a rule still matches. Unbound registrations and sites without the triggers behave as before.

The cron part `expworkflow` enables approved accounts (`expWorkflowAccountEnabler`, after the publish step): an
instance of `register` in a `published` stage whose user is disabled gets `user/activation` (enable) and
`expUserActivation::finish()`; only when the account reads back enabled does it note `account_enabled`, otherwise the
attempt counts as a failure (`sweep_failed account:<id>`) and the cron part gives up after `[Runtime] SweepMaxAttempts`
(`sweep_gave_up account:<id>`). With `VerifyUserType=email` and an open account key it does nothing but note
`awaits_confirmation` once; the applicant's click enables the account.

Enabling and finishing are retried apart: after the account reads back enabled the cron part notes
`account_enabled_pending_finish` before it resumes the registration. If the resumption fails, the next run only resumes
it (no second activation) and then notes `account_enabled`; if an administrator disabled the account in between, it
notes `account_disabled_before_finish` and leaves the registration as it is.

The cron part enables an account once per instance. An account of an approved instance it finds enabled without its own
note (the confirmation link, an administrator through `user/setsettings` or the unactivated-users list) gets the note
`account_enabled_elsewhere`; so does an account whose key is gone after `awaits_confirmation` was noted (every enabling
removes the key) while it is disabled. After either note an administrator's disabling stands. Only notes the cron part
wrote as the system user count. Not covered: an account enabled and disabled again within one cron interval, on a site
without e-mail confirmation, is enabled once more by the next run. A trashed or deleted user object is left out. The
cron output line counts the accounts enabled.

**Kernel group approval.** The kernel's own approval of accounts placed in chosen groups is the workflow event
`expuserapprove` on `content/publish` (before); it holds the user object's publication, not the account, and stays as
it is. Both may be active for one account: the enabler's `expUserActivation::finish()` resumes `user/register`, whose
publish step meets that event, so the registration is complete only when both approved.

**Not covered.** The enabler does not read the status that `expUserActivation::finish()` returns (for example
`STATUS_CANCELLED` from a held publication): a call that returns counts as finished and notes `account_enabled`.
Enabling and finishing are not one transaction; a failure between them is the retry described above, but a finish that
partly ran before it failed runs again from its start. The sweep and the enabler take no lock, so two parallel cron runs
can both enable the same account and call `finish()` twice.

**E-mail confirmation.** With `VerifyUserType=email` the applicant still has to click the link: the confirmation
before approval is refused (`awaits_approval`) and keeps the key, so the same link works after the approval. A
confirmed address does not approve the account, and an approval does not confirm the address.

**Administrator activation.** `user/unactivated` and the signed approval links run the same `user/activation`; the
gate refuses them too until the stage is `published`. An administrator who wants the account earlier fires the
approving transition instead.

**Rejected accounts are never deleted automatically** (owner decision); a refused account stays disabled and an
administrator removes it by hand.

## Approval from the mail

The `approval_mail` action mails each approver of a waiting stage one personal link per decision they may take, so a
decision needs one click on a confirmation page instead of a visit to the Workflow tab. The action ships inert: no
definition contains it, and nothing is sent while `[Outward] Delivery` is `disabled`.

**Setup.**

1. Run `install-schema` for the siteaccess (table `expwf_mail_link`, see `INSTALL.md`).
2. Put a random key of at least 32 bytes into the secrets override and point `[MailApproval] LinkKeyRef` at it (a
   reference into `[Webhook] Secrets[]` or `env:<NAME>`, as for webhook secrets). The key must not be the callback key
   (`[Callback] TokenKeyRef`): one key per purpose.
3. Set `[MailApproval] BaseURL` to the absolute site address (scheme and host); links are `BaseURL` +
   `/expworkflow/approve/<token>`.
4. Enable `[Outward] Delivery`, add the action to the `on_enter` of a `waiting` stage in a definition and publish it.

| Setting (`[MailApproval]`) | Meaning |
|---|---|
| `LinkKeyRef` | reference to the signing key; empty or unresolvable means the delivery fails and nothing is sent |
| `BaseURL` | absolute site URL used in the links; empty means the delivery fails and nothing is sent |
| `LinkLifetime` | hours a link stays valid, 72 by default, 1 to 720 (larger values are clamped) |
| `MaxRequestsPerMinute` | requests per minute and client before the link page refuses (20 by default) |

**Parameter `transitions`.** A list of ids of person transitions leaving the stage; empty or missing means all of them.

**Recipients.** The approvers of the stage at the time the action runs, the same list the collaboration task uses
(assignees, or the reviewers the author chose). The recipient key is `user:<id>:e<entered>`, so the outward ledger
(`expwf_outward`) sends once per approver **and stage entry**: a stage that is entered again mails again, a retried job
does not. Approvers added after the entry get no link; the inbox and the tab still work.

**What the mail contains.** One plain-text mail from the kernel mail transport. For each recipient the action offers
the transitions that user may fire now (rights, facts and chosen reviewers as in the tab), without the transition the
user already voted for; one link per offered transition. When nothing is left the delivery is recorded as
"nothing to offer" and no mail is sent. A user who is disabled, deleted or has no e-mail address is recorded as
delivered with the note "not delivered: user disabled, deleted or without e-mail". A link is a signed token of at
most 512 characters (instance, stage entry, user, transition, expiry); it carries no secret except its signature and is
never written to the log or the history.

| Text key | English text |
|---|---|
| `approval_mail_subject` | `[%site] Decision needed: %content – %stage` |
| `approval_mail_content` | `Content: %content` |
| `approval_mail_stage` | `Stage: %stage` |
| `approval_mail_workflow` | `Workflow: %workflow` |
| `approval_mail_link_line` | `%transition: %url` |
| `approval_mail_expires` | `These links are valid until %time.` |
| `approval_mail_warning` | `This link acts for you. Do not forward this mail.` |
| `approval_mail_test_notice` | `Test mail: the links do not work.` |

**Gate, preview and test mode.** The mail passes `expWorkflowOutwardGate` like every outward delivery: with the switch
off, no mail is sent and the history notes it; bulk operations suppress it. The preview and test mode never mint a
token and never read the key: the preview shows the placeholder `<link>` instead of each URL, and a test run sends the
tester the same mail with the placeholders and the test notice. A failed send is recorded without the body, because
the body holds the links.

**Ledger per stage entry.** `expwf_mail_link` holds one row per instance, stage entry and approver
(`expwf_mail_link_once`), written in the same transaction as the decision, so a link works once per approver and entry:
after one decision every other link of the same mail is refused. The cron part `expworkflow` deletes rows older than
31 days (the longest link lifetime plus a day).

**The confirmation page.** `expworkflow/approve/<token>` (`expWorkflowMailLinkPage`, view without a policy:
`AnonymousAccessList[]` and `PolicyOmitList[]` in the extension's `site.ini`). The page first closes the browser's
session, if there is one, so a signed-in session in the same browser is neither used nor changed and no cookie is
sent; the decision is taken as the user of the link, with that user's rights at the time of the click. GET shows the
content, stage, workflow and transition, "You decide as %user.", the comment field and, for a quorum, the votes so far;
it writes nothing. The button posts to the same address and decides; the form carries no field for the link (the
address is the link). In a browser with a signed-in session the form carries that session's own `ezformtoken` field,
because the kernel checks the form token of a signed-in session before any view runs. Answers carry
`Cache-Control: no-store`, `Referrer-Policy: no-referrer` and `X-Robots-Tag: noindex`; the status is 200 (shown,
decided), 404 (not valid, user gone), 410 (expired, decided, used), 403 or 409 (refused by the engine), 429 (too many
requests). The page has its own small layout (`approve_pagelayout.tpl`, no admin menu, no script) and reads its
templates from the extension, so it works on any siteaccess `BaseURL` points to. The Workflow tab's history shows the
step as "%user (via mail link)" with the comment. Each refusal is one line in `expworkflow-link.log` with a reason
code and the verified instance and user, never the link or the client address.

## Inbound callbacks

A `callback` transition leaves its stage when an external system answers. The outgoing webhook delivery of the stage
carries the offers (`callbacks`, see "Webhooks"); the system answers with one signed request per transition.
The endpoint ships off: it answers 404, as if it did not exist, until `[Callback] Enabled` is `enabled` and
`[Callback] TokenKeyRef` resolves to a key of at least 32 bytes (`INSTALL.md`, "Inbound callbacks").

**Request.** `POST <url>` of the offer (`<BaseURL>/expworkflow/callback/<instance uuid>`), with these headers and a JSON object as body.

| Header | Value |
|---|---|
| `Content-Type` | `application/json` |
| `X-Expworkflow-Timestamp` | the unix time of the request; it may differ from the server clock by `[Callback] ClockSkew` seconds (300) |
| `X-Expworkflow-Signature` | `sha256=` + the hex HMAC-SHA256 of `<timestamp>.<raw body>` with the hook secret |
| `X-Expworkflow-Request-Id` | optional, 1 to 36 of `A-Za-z0-9-`; kept as `job_uuid` of the history entry, else a uuid is made |

Body: `{ "transition": "<id>", "token": "<token of the offer>", "expires_at": <unix time of the offer>, "note": "optional" }`.
`note` is cut to 1000 characters and loses control characters except newline; it becomes the comment of the history
entry. The body may be `[Callback] MaxBodyBytes` bytes (16384) at most. The timestamp is inside the signed string, so an
old body cannot be replayed.

**Answers.** Every refusal of one kind is the same, byte for byte; the reason is in the server log only.

| Status | Body | Meaning |
|---|---|---|
| 200 | `{"result":"fired","instance":"<uuid>","stage":"<new stage id>"}` | the transition fired |
| 401 | `{"error":"invalid_request"}` | wrong method, body, instance, transition, hook, timestamp or signature |
| 404 | `{"error":"not_found"}` | callbacks are off or have no key |
| 409 | `{"error":"not_valid"}` | token wrong or expired, the stage was left, or the offer was used already |
| 429 | `{"error":"too_many"}` | too many requests from this address (`MaxRequestsPerMinute`, 30) or too many refusals for this instance (`MaxFailuresPerInstance`, 10 per 15 minutes); `Retry-After: 60` |
| 500 | `{"error":"server_error"}` | the server failed. The move itself (stage, history, the claim of the offer) is one database transaction that is rolled back when it throws, so a 500 from there leaves the instance as it was; effects already sent outside the database are not undone |

All answers carry `Cache-Control: no-store`, `Content-Type: application/json` and `X-Content-Type-Options: nosniff`, and no cookie.

**One use per stage entry.** The offer is valid once for the stage entry it was made for. A second request with the same
token gets 409 and writes nothing; a stage that is entered again offers a new token. The history entry says
`fired_by` `callback` and names the hook.

**Failure counters.** Each refusal for a well-formed instance uuid counts in a small file under
`<VarDir>/cache/expworkflow/callback-rate/fail`, known instance or not (a 429 for known uuids only would tell which
exist). The cron part `expworkflow` deletes counters idle for two windows (30 minutes); in addition one refused request in
`[Callback] FailurePruneOneIn` (500; 0 = cron only) deletes up to 50 of them itself. `FailurePruneOneIn` is read like
the other limits; the cron siteaccess must share the endpoint's VarDir. The address limit counts IPv4 per address and
IPv6 per /64, so the number of new counters a client can create stays bounded by `MaxRequestsPerMinute`.

**Log.** A refused request is one line in `expworkflow-callback.log` of the siteaccess log directory: status, reason
code, client address (cleaned) and the instance uuid when it was well formed. Never the token, the signature, the body or the note.

**Receiver example (PHP).** The receiver keeps the hook secret and sends what it was offered.

```php
$offer = $callbacks[0];                         // from the delivery body: transition, url, token, expires_at
$body = json_encode( array( 'transition' => $offer['transition'], 'token' => $offer['token'],
                            'expires_at' => $offer['expires_at'], 'note' => 'Checked by the agency' ) );
$timestamp = (string) time();
$signature = 'sha256=' . hash_hmac( 'sha256', $timestamp . '.' . $body, $hookSecret );
$ch = curl_init( $offer['url'] );
curl_setopt_array( $ch, array( CURLOPT_POST => true, CURLOPT_POSTFIELDS => $body, CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HTTPHEADER => array( 'Content-Type: application/json', 'X-Expworkflow-Timestamp: ' . $timestamp,
                                 'X-Expworkflow-Signature: ' . $signature ) ) );
$answer = curl_exec( $ch );                     // 200 {"result":"fired",...}
```

## Review options

Options on a person transition that leaves a `waiting` stage. `quorum` and `veto` belong to the transition that
carries them; `author_selects` and `reviewers_may_edit` describe the stage the transition leaves (see later sections).

- `quorum { min }`: the transition fires only when `min` distinct users have voted for it in the current stage. Each
  call records a vote and returns `voted` with the count (`n/min`); the vote that reaches `min` fires the transition in
  the same call. One vote per user and stage: voting for another transition of the stage moves the vote.
- `veto: true`: one vote is enough, the transition fires at once. Veto wins over `min`.
- A vote request carries the `modified` value the user saw. If the stage changed or the stage was re-entered after
  that (`votes_reset` is newer than the seen `modified`), the vote is refused as `outdated`.
- Entering a stage clears its votes and sets `expwf_instance.votes_reset`; a reviewer edit (`edit_version`) does the same.

History kinds (`expwf_history.kind`): `fire` (a transition fired, also the firing entry of a quorum, written after the
vote entries of every voter), `vote` (a vote that did not fire) and `comment`. Drift and migration entries are `fire`.

### Author selects reviewers

`author_selects { from_groups, min, max }` on a person transition that leaves a `waiting` stage means the author names
the reviewers of that stage (the first outgoing transition that carries it wins). The choice is made on the **Workflow
tab of a draft** with "Choose reviewers": it starts the instance for the creator of the version when none runs and
stores the chosen users. Every chosen user must be a member of `from_groups` (else the whole choice is refused with
`reviewer_not_allowed`), and the number must lie within `min`..`max` (else `reviewers_too_few` or `reviewers_too_many`).
A refused choice stores no reviewers; the instance may already have been started by the call.
The tab lists the eligible members as a checkbox group by name, sorted by name. `[ContentTab] ReviewerCandidateLimit`
(default 50) caps it: with more members, or on a build without the member lookup, the tab keeps the field for user ids.
The tab refuses fewer than `min` or more than `max` before it sends; the server checks again.
An empty list means no restriction. Once reviewers are stored, only they may fire the stage's transitions, and the
collaboration item uses them (plus the author) as participants instead of the assignee groups.

Gate refusal: publishing a version whose submit would enter such a stage with fewer than `min` reviewers stored does
not defer. The gate sets the version back to a draft and writes the history note `reviewers_missing`; the author
chooses reviewers and publishes again. What the kernel shows the author on the page after the cancelled publish has
**not been measured** yet (needs a test database account, see the docblock of `expWorkflowGateTypeTest`): the process
ends cancelled and the publish stops without a change to the node, but the message text is unrecorded.

A reviewer choice stays valid for a renewed submit after `send_back`; it is not asked again each round.

### Reviewer edits

`reviewers_may_edit: true` on a transition that leaves a `waiting` stage lets the assignees or chosen reviewers of that
stage correct the content while it is in review. The Workflow tab and the inbox full view offer "Edit as reviewer"
(`expworkflow/revieweredit/<instance uuid>`, POST with form token) to a user who is an assignee or chosen reviewer and
who has `content/edit` on the object.

**Why a copy.** The kernel lets only the creator edit a draft and lets nobody edit a pending version. The action
therefore creates a new draft copied from the pending version (`createNewVersion()`); its creator is the reviewer, the
author stays the creator of the first version. The number of the copy is stored in `expwf_instance.edit_version` and the
reviewer lands in the normal editor.

**What happens to the old version.** When the reviewer sends the copy for publishing, the gate finds a version without
an instance of its own that is the `edit_version` of a running instance and *rebases*: the instance follows the copy,
`edit_version` goes back to 0, every vote is cleared (`votes_reset`), and the history gets a `fire` entry with the note
`reviewer_edit v<old>→v<new>`. The deferred process of the old pending version ends as `cancel_superseded`: the old
version is archived and its process cancelled, so no stray draft of the author remains; the author can still open it in
the version list. Votes already given are lost on purpose, they were given for different content.

The resulting version statuses after the full round (copy published, author's version archived) are asserted by
`expWorkflowReviewerEditTest::testEndToEndReviewerEditThenQuorumPublishesTheReviewersVersion`, measured on a throwaway
database on 01.12.2026: the reviewer's copy is published, the author's version is archived and stays readable in the
version list.

## Edit lock

A stage can limit who may edit the content while an instance sits in it. The stage attribute `edit` takes:

| Value | Who may edit |
|---|---|
| `anyone` | Everyone the kernel allows (the default; an absent key means the same) |
| `author` | The creator of the version the instance follows |
| `assignees` | The assignees of the stage and the reviewers the author chose (the same set as for tasks, votes and reviewer edits) |
| `nobody` | No one, for example `edit: nobody` in a legal check |

**Narrowing only.** The rule never grants. It narrows what the kernel and the roles already decide: a user whom the
roles refuse stays refused, and a user whom the stage excludes is refused even if a role allows them. Content without a
running instance is left as the kernel decided. An instance whose definition cannot be read is skipped and logged once
per affected instance, so a broken definition cannot lock content out; the other running instances of the object still apply. With several running instances of
one object (different versions) the most restrictive stage wins. The lock covers the object in every language.

**Kernel hooks used.** The listener `content/edit/access` (`expWorkflowKernelEditLock::editAccess`, registered in
`settings/site.ini.append.php`) filters the edit decision of the kernel; it is asked for the edit view, for a draft of
published content and for every direct address; the kernel's `content/history` and `content/removeeditversion` views
ask `editAccess()` too, so the same rule applies to them. The kernel has no filter on publish, so the gate decision has one more
row (see "Runtime and gate"): a publish by a user whom the stage of a running instance excludes ends as
`cancel_to_draft` with the history note `edit_locked:<stage>`; the draft stays. The workflow system user
(`[Runtime] SystemUserID`) is never refused by this row, so an approved publish is not refused by the stage it just
left, and neither are importers and the cron run that carries out a publish. The row looks only at other versions: the
version the instance follows, its reviewer-edit copy and the cron re-run of its own deferred process are never refused.
The history note is written on the instance that holds the lock, because the published version may have no instance of
its own. As the lock covers every language, a translator publishing a translation draft is refused while a
parent-language stage excludes them, and the translation join cannot start until that stage is left or the instance is
cancelled. No kernel file is changed.

**Web requests only.** The listener is registered under `[Event] Listeners[]`, which is attached for web requests only;
`[RunnableSettings] Listeners[]` (cron parts, queue workers) is deliberately not used. Those processes are not an editor
at the edit view, and a publish they carry out still passes the gate row (the workflow system user is exempt there). Code that calls `editAccess()` from such a process (for example a queue job that publishes for a
user) therefore does not see the stage rule on the edit side; the publish row covers the publish.

**Cost.** Each check makes one indexed query on `expwf_instance (object_id, status)` and nothing else for content
without an instance. There is no cache, so a long-lived process never serves a stale stage.

**Reviewer edits.** A reviewer edit opens a draft copy for the reviewer, so `author` and `nobody` would refuse it. The
validator reports `edit_conflicts_reviewer_edit` for that combination; `anyone` and `assignees` work with reviewer
edits unchanged. The validator also reports `edit_assignees_empty` and `invalid_edit` (see "Validation findings").

### Workflow stage limitation

The role editor offers the limitation "Workflow stage" (internal name `WorkflowStage`) on the policies `content/edit`
and `content/publish`. Its values are the stages of the published workflow definitions, written
`<identifier>/<stage id>`. A policy with the limitation applies only to content that has a running instance in one of
the chosen stages; it combines with the other limitations of the policy (Class, Section, Subtree and so on), and the
lists of editable content apply the same condition. The handler is `expWorkflowStageLimitation`, registered in
`settings/site.ini.append.php` under `[RoleSettings] LimitationHandlers[WorkflowStage]`.

- **Across workflows.** One role can name the stage "Draft" of two workflows: it then covers content sitting in that
  stage of either workflow and no content in any other stage.
- **Removed stages.** A stage that is no longer in the published definition matches nothing, not even an instance
  that still runs on an older version of the definition.
- **Content without an instance.** The kernel treats a policy whose limitation does not match as not granting, so a
  policy with this limitation allows nothing for unbound content (content with no running instance). Combine it with a
  second policy without this limitation for unbound content, for example one limited by Class, Section or Subtree;
  another policy may grant what this one does not.

**Relation to the State limitation.** The kernel's State limitation works on object states, and the workflow keeps a
state group per workflow, so a role built on it needs one entry per workflow group and has to be edited whenever a stage
is added. The Workflow stage limitation names the stage across workflows and needs no role change when a stage is
added.

**Relation to the edit lock.** The edit lock narrows only and never grants. The limitation works through roles: it is
what a policy grants or restricts, and a user whom the roles refuse stays refused. Use the lock for a rule that belongs
to the stage itself, and the limitation to give a role access only while content is in certain stages.

## Timers

A `timer` transition leaves its stage by itself when a date is reached. On entry to the stage the engine schedules one
row in `expwf_timer` (`state` `pending`) and one queue job `expworkflow.timer` with `not_before` set to the due time.

- `at: { attribute: <identifier> }` is due at the value of that date or datetime attribute in the instance's version.
  `at: { after: <ISO 8601 duration> }` is due at the entry time plus that duration.
- `fallback` applies when the attribute is empty, or the class has no such attribute: `now` makes the timer due at
  once, `never` (the default) schedules nothing.
- "At once" means the due time is the entry time. The job is ready on the next worker pass; the transition is not fired
  inside the request, because firing is a side effect that belongs in a queue worker.
- The job fires the transition with `by=timer` and sets the row `fired` in the same transaction. A row that is missing
  or no longer `pending`, or an instance that has left the stage, ends the job without effect.

### Reminders

`remind: { before, to }` on a timer transition adds a second row with `kind` `remind` (column `expwf_timer.kind`,
default `fire`), due at the fire time minus `before`. A reminder already past at scheduling becomes due now, so it is
sent once rather than never. A timer with `fallback` `never` and no date has no reminder.

A due reminder enqueues the action `notify` with `on` `remind`, `to`, the transition id and the fire due time. The class
of `notify` is registered by `add-workflow-integrations`; until then the reminder job ends `fail` with "action notify
has no class" (visible in the queue's dead letters). The reminder logic is complete, its delivery is not.

### Watching jobs

A watcher that waits for the result of an action job looks again every `WatchInterval` seconds (`[Runtime]` in
`expworkflow.ini`, default 30). A done job whose result has `follow` (a job uuid) is replaced by that job, at most 5
hops; the final job decides `done` or `failed`.

## Admin pages

The pages sit in the setup menu and need the policy `expworkflow/design`.

Status: list, editor, tab and overview are built; the browser measurements (tasks 1.3 and 8.4) and the database tests
(no `exp_test` account yet) are still open.

### List

`expworkflow/list` shows one row per definition: identifier, name, the published version, the newest version, the
bindings (class, section, role, group), and the running instances per stage. Above the table, **New workflow** opens the editor on an empty definition. Each row offers:

- **Edit** opens the editor on the newest version (a draft newer than the published one, else the published one).
- **Duplicate** copies the newest version as draft version 1 of a new identifier, typed into the row's inline form;
  bindings are not copied.
- **Archive** turns the published version into archived. Running instances continue on their pinned version; the
  rules stay but resolve to nothing until a version is published again.
- **Move** appears only when instances run on an older version than the published one, and moves them to the
  published version. Instances the migrator refuses are listed with their stage. Each instance is re-pinned in one
  transaction that locks the target version first, so a draft deleted at the same time is never pinned
  (`definition_gone`). The move also replaces the pending timers of the instance's stage by the timers that stage has
  in the published version (due times counted from when the instance entered the stage, as on entry), and refuses an
  instance that waits for a job when the published version has no job transition for both `done` and `failed` from
  its stage (`stage_incompatible`, in a dry run too). D:fix-workflow-runtime-robustness/2

Duplicate, archive and move run through `expworkflow_list.js` and `expworkflow_api.js`; the result is written into the
status line above the table and the page reloads after a success.

### Tab

The Workflow tab of the content view shows, per running instance: the current stage with a read-only mini graph
(the stage is outlined), pending timers, a link to the waiting job (only for users with `expqueue/view`), the
history, and the transitions the user may fire with a comment field. A comment is required where the transition says
so. For a draft version without an instance the tab offers a start button.

Fire and start run through `expworkflow_tab.js` and `expworkflow_api.js`; the page reloads after a success, and an
error is written into the status line at the top of the tab.

The tab shows a line "Moves on when the object gets the state <Group: State>." per state transition of the stage of a
running instance (names translated from the kernel state objects). The history names "Object state" as the one that
fired such a transition, and an instance started by a binding with a start state carries the note "Started because the
state <Group: State> was assigned." (`state_start:<group>/<state>`). D:add-workflow-object-state-trigger/10

For a running instance whose stage has condition transitions the tab also shows "waits for" rows: one sentence per
test that does not hold yet on the saved version, in the order of the transitions and tests ("%attribute: empty",
"%attribute: alternative text missing", "%attribute: no related object", "No related object of class %class", "No
related object"). The attribute name is the class's name in the reader's language, the identifier when the attribute
is gone. The facts are read once per instance; a failing reader leaves no rows. The history names "Condition" as the
one that fired such a transition. D:add-workflow-condition-transitions/7

#### Cancel

A running instance has a **Cancel workflow** button for users who may cancel that instance, decided per instance:

- a holder of the policy `expworkflow/cancel` whose limitations (Workflow, Class, Section, Subtree) cover the
  instance's workflow and content, or
- the author of the instance's version (its creator) while that version is not published (draft or pending), so an
  author can withdraw a submission without the policy.

Both ways also need read access to the content; without it the instance looks missing. The policy
`expworkflow/design` alone does not cancel, and approvers reject through the stage's transitions, not by cancelling.
The tab and the editorial dashboard offer the button only where the rule holds; a request that does not meet it is
refused with "You may not cancel this workflow." The button opens an in-page confirmation with an
optional comment; nothing is sent before **Cancel workflow** is confirmed there. The instance then ends with the
outcome `cancelled` where it stands:

- the status changes by compare-and-set with a fire token, so two cancels of one stale view cannot both succeed; the
  second one is refused with `not_running` (already finished or cancelled) or `changed` (the instance moved since the
  tab was loaded);
- a history entry of kind `cancel` records user, time and comment;
- the timers of the stage and a queued watch job are cancelled, and the collaboration item is closed with the outcome
  `cancelled`;
- a version that waited for publishing becomes a draft again. A deferred publish process of that version ends on its
  next run, through the publish gate (`cancel_to_draft`, see "Runtime and gate").

Cancelling does not raise a workflow event and does not run the actions of the stage, and the object state stays as it
was. The command line does the same: `cancel <uuid> [--comment=…]` acts as the workflow system user (`[Runtime]
SystemUserID`).

#### Ended instances

Below the running instances and the drafts the tab lists the instances that ended (finished or cancelled) for this content in one
folded group **Ended workflows (n)**, the one that ended last first, at most `[ContentTab] EndedInstanceLimit` (default 10). Each row is
a folded `<details>`: the summary names version, workflow, outcome with the stage it ended in, and the time; opening it
shows the history with comments and, for a cancel, who cancelled and why. An instance whose definition version no
longer exists is left out of the list.

#### Deploying cancel and ended instances

No new table. The expqueue worker of the cron job starts a fresh PHP
process every minute and runs the new code with its next slice; restart a long-lived worker process only if you run
one, so that it cancels watch jobs with the new code.

### Editor

`expworkflow/edit` is the visual designer: stages and their transitions are drawn on a canvas, bindings and the
definition's properties are edited in a side panel, and a version is saved as draft or published from there.

- **Palette:** `+ Stage` adds a stage; `+ Person`, `+ Job` and `+ Timer transition` add a transition to the selected
  stage. Each transition is a labelled edge, coloured by its kind.
- **Side panel:** selecting a stage or a transition shows its fields: radio groups and checkboxes for choices, text
  fields for names and durations, JSON fields for actions. There is no colour picker and no drop-down list.
- **Look:** a stage is a box with a coloured dot, its name, its description (when set) and a mark for the start stage;
  a job transition shows a job badge. Transition labels are pills with a gear (job) or clock (timer) icon (person
  transitions have none), coloured by trigger. The canvas has a dotted background, a border and scrolls; a legend in its corner explains the
  colours. All colours come from the admin4 tokens, so the editor follows light and dark mode. Below 1100 px the side
  panel moves under the canvas.
- **Stage colour:** the panel offers six swatches: `#3b6ea5`, `#6a8f3a`, `#b5791f`, `#a53b3b`, `#7a4fa0` and
  `#888888`. There is no free colour field. A colour stored in a definition that is none of the six stays in the
  document unchanged and survives a save; on the canvas the dot then shows the dot of the stage kind. New stages
  are placed in the first free visible grid cell, below the visible area when it is full.
- **Definition fields:** with nothing selected the side panel shows the definition's identifier, name and start
  stage. The identifier is typed for a new workflow and fixed after the first save (bindings need it, so adding
  one before that asks to save first); renaming the start stage moves `start` along.
- **Validate, Save as vN, Publish, Discard:** Validate runs the server checks and marks stages and edges that have
  findings. Save writes the next draft version; Publish is enabled once the saved draft has no unsaved edits since.
  Discard asks, then restores the last saved state (the loaded one before the first save).
- **Bindings:** the chips above the canvas show the rules of the identifier. `+ Binding` opens a form (class, subtree
  node ID, section, language, priority, enabled); a chip's switch enables or disables the rule and its remove button
  deletes it. Bindings are saved immediately by the server, independent of Save and Publish. Ties and findings
  are reported in the status line.

- **Review options:** a person transition that leaves a `waiting` stage shows the options of
  [Review options](#review-options) in the panel: the number of votes needed (`quorum`), `veto`, the reviewer
  choice (`author_selects` with the groups to choose from and a minimum and maximum) and `reviewers_may_edit`;
  the last two apply to the stage the transition leaves. Other transitions and stages show none of them. A minimum above the maximum is reported by the
  server and marked on the transition. Empty `quorum` and `author_selects` values are left out of the saved document.
- **Fired by:** the transition panel starts with the choice person, job or timer. Switching keeps id, name, from, to
  and actions, drops the keys of the old trigger and starts the new one from its defaults (job: `on` = `done`; timer:
  `fallback` = `now`); the edge changes colour. Job is offered only when the stage the transition leaves runs a job action (in `on_enter`). A new
  transition is selected at once, so its panel is open. The reminder recipient (`remind.to`) is a choice of author,
  owner or assignees, or a `user:<id>` or `group:<id>` typed into the field beside them.
- **Object state trigger:** the choice person, job, timer or **Object state** also offers the state fields: a radio
  group of state groups, then one of its states. The stage's own group (`ownStateGroup` of the editor config) is left
  out; without another usable group a notice replaces the fields. The transition row, palette and legend use the icon `a4-bi-flag`, the arrow gets the class
  `expwf-by-state`. The state is kept as `state` in the definition.
  D:add-workflow-object-state-trigger/10
- **Condition trigger:** the choice person, job, timer, object state or **Condition** shows the rows of `when.all`.
  Each row has the test as a radio group (the tests of `expWorkflowCondition::TESTS`), then the attribute as a radio
  group, or for `related` the class (a radio group of the classes, with "Any class" leaving `class` out). The
  attributes come from `classAttributes` of the bound classes, once each, filtered by the datatypes the test fits
  (`conditionTests` of the editor config, from `expWorkflowCondition::DATATYPES`; `filled` fits any). **Add test** adds
  a `filled` row and is disabled at the limit of 20; **Remove test** deletes the row. Changing the test keeps the
  attribute only if it fits the new test. Without a bound class a notice asks to bind one first; a test with no
  fitting attribute shows a notice. The transition row, palette and legend use the icon `a4-bi-check2-square`, the
  arrow gets the class `expwf-by-condition`. Switching to another trigger drops `when`; switching to this one starts
  with no tests (the finding `condition_missing` until a row is added). The panel builds DOM with `createElement`
  only, as the rest of the editor. D:add-workflow-condition-transitions/7
- **Binding start choice:** `+ Binding` also asks "Starts: when published (default) / when the object gets a state"; for
  the second, state radios follow and `start_state` (`<group>/<state>`) is posted, for the first nothing is. The chip
  reads "starts at state ...".
- **Description:** a stage may carry a plain-text `description` of at most 200 characters. The panel has a field for
  it; the canvas box and the stage line in the content tab show it. A longer or non-text value is the finding
  `stage_description_invalid`.
- **Object states:** the workflow panel offers the object state groups of the installation (groups whose identifier
  starts with `ez` are kernel groups and are not listed) as radio choices; the first choice, "Own group of this
  workflow", leaves `state_group` empty, so the runtime uses its own group `wf_<identifier>`. The stage panel shows
  read-only which state the stage sets in the chosen group, or that the state does not exist yet; the runtime
  creates it when the first instance starts.

- **Header:** above the canvas a header line shows the workflow name, a chip with the shown version and its status
  (draft, published or archived), a chip for the class and subtree of each binding (a rule without a class shows
  "any class"; repeated chips are shown once) and a line such as "v3 published". Instances still running on a
  version other than the published one are counted there ("12 running instances on v2"). The counts are those of
  the moment the editor was loaded.
- **Tools:** the toolbar has zoom in, zoom out, fit to window and delete selected. Delete selected removes the
  selected stage with its transitions, or the selected transition. For an existing workflow Save is enabled only when the document differs
  from the loaded or last saved one: changing a value and changing it back leaves it disabled.
- **Findings:** Validate lists the findings below the canvas, one entry per finding with the stage or transition it
  concerns; selecting an entry selects that stage or transition and shows its panel. The status line reads
  "Findings: N".
- **Versions:** the versions section lists every version with its status and date, at most
  `[Editor] VersionListLimit` (default 20, newest first; a line says how many are shown). Open shows another version at `expworkflow/edit/<identifier>/(version)/<n>`. Any version other than the one the editor would pick
  (a draft newer than the published version, else the published one) opens read-only: no Save, Publish or Discard, inputs disabled, and a line
  says to open the current version to edit. Delete draft (permission `expworkflow/design`, asks first, form token)
  removes a draft that no instance references and that is not the only version; a published or archived version is
  never deleted. The server decides and answers with an error message when it refuses. The open draft can be deleted
  too; the editor then loads the version it picks now. A read-only version cannot be changed on the canvas either:
  stages cannot be dragged or connected, boxes have no remove buttons, and the bindings cannot be switched, removed or
  added; a click on a stage still shows its panel.

### Inbox

A review task in the admin inbox (`collaboration/view/summary`) is titled "<content name> – <stage name>"; a part that
is empty is left out together with the dash. The title comes from `expWorkflowCollaborationHandler::title()`, which
reads the instance's definition version and falls back to the stage id when the stage has no name, and to
"#<object id>" when the content version has no name. With neither part the title is "Workflow task". The line view shows
the title as the link and the workflow name in brackets behind it. The full view shows "<workflow name> / <stage name>"
in the badge instead of the stage id.

A user who is both the author of the content and an assignee (or chosen reviewer) of the stage is listed with the role
approver, so the kernel shows the item under "awaiting your decision". That author still sees the item (as approver), also
after the task is closed. A user has one participant link per item; the first role wins and approvers are added first.

### Editorial dashboard

`expworkflow/dashboard` (setup menu, **Editorial dashboard**) is a board of the running work, laid out as a Kanban
board: one board per published definition, a column per stage, a card per instance. Columns have equal widths;
when they do not fit, the board scrolls sideways and says so, and the column headers (name, card count, collapse
button) stay at the top of the board while it scrolls. A collapsed column is a narrow strip with its name and count;
the browser remembers it per board and stage. A column and its cards take the stage colour of the editor (the kind
colour when none is set).

A card shows `#<object id>`, the content name (linked to its view, or to the version preview while the content has no
node yet), the class, the assignees as initials, author, time in stage, the next pending timer (marked when overdue),
the votes `n/min` per quorum transition, the number of comments (notes people wrote on the instance, not the runtime's
codes), and a button for each transition the viewer may fire, plus a link to the Workflow tab (content with a node).
The buttons run through the same server function as the Workflow tab, so firing from the board moves the instance
exactly as the tab does. A transition that requires a comment has no button on the board; fire it from the Workflow
tab.

**Drag and drop.** A card can be dragged when the viewer may fire at least one transition. A drop on another column
of the same board fires only when exactly one of those transitions leads to that stage and it needs no comment; the
drop then presses that transition's button. Otherwise the drop is refused with a message: no transition leads there,
several do (use the buttons), or the one that does needs a comment (use the Workflow tab). The buttons remain the
keyboard way.

Filters are a GET form: workflow, class, subtree (a path such as `/1/2/`), language, **Assigned to me** (the viewer is
an approver participant of the instance's collaboration item) and **Overdue** (a pending fire timer with `due < now`).
Each column is paged (20 cards per page), and its count comes from a `COUNT(*)` with the same conditions as the
cards, so a column never counts what it does not show.

**Read rule.** The board shows what the viewer may read:

- Content with a main node: the kernel's `content/read` condition on that node. A content in a subtree the viewer may
  not read is neither shown nor counted.
- Content never published (a first version in review has no node yet): only its creator and the participants of the
  instance's collaboration item, the people who already have it in their inbox. This content is not checked against
  `content/read`, because it has no node to check.

**Policy.** The function `dashboard` of the module `expworkflow` opens the page, with the limitations Workflow, Class,
Section and Subtree. A limitation narrows the board; an unknown or empty limitation closes it rather than opening it.
The user, the permission and the limitations are computed on the server and win over anything in the query string, so
a filter can only narrow the board further. The buttons need the policy `transition` as well. The board lists only the
workflows its `dashboard` policy allows.

### Overview

`expworkflow/overview` is a read-only page that reports definitions and their bindings, kernel workflows that may
conflict with the gate (including double approval), and running work such as overdue timers and stuck jobs.

The page has three sections: definitions with their published version and rules (warnings for ties and for a published
definition that no enabled rule binds); kernel triggers with their events (approval, wait-until-date, multiplexer and
the gate marked) and the gate and double-approval warnings; and running work (instances per stage, overdue timers,
watchers waiting longer than `[Overview] WatcherWarnAfter`, dead letters per job type, instances with drift). The failing-webhook list counts only attempts that were sent: an attempt held back because outward delivery is
switched off or a suppression held it is not a failure of the receiver (the figure "Delivery switch" explains the
switch, the delivery log names a suppression), and the webhook list words it "Not sent: …" instead of "no answer". A
real failure after a held-back attempt still shows, because only the latest attempt counts.

## Notifications

With a kernel that has the notification service (`expUserNotificationService`), expworkflow tells the people a
change concerns, in the admin bell and the notification list. Without the service nothing changes and nothing is
logged. The events:

| Type | When | Who gets it |
|---|---|---|
| `workflow.task_waiting` | a stage opens a task (a collaboration item) | the item's approver participants |
| `workflow.registration_waiting` | the same, for an account registration | the approver participants; no object id |
| `workflow.timer_expired` | a timer moved an instance on (not a reminder) | the assignees of the stage that was left |
| `workflow.request_refused` | a change gate was refused (a held delete, move or hide) | the requester |
| `workflow.submitted` | a publish was deferred into review by the run that started or submitted the instance | the user who published; browser only |

`workflow.submitted` reads "In review: <title>" and shows as a notice in the browser on the next page, with no list entry
and no mail; the cron re-run of the same process and an accepted publish add none.

Each is sent once per task, timer row or refused process (event key), and the acting user is skipped, so a refusal
the requester sees at once in the web request is not notified again, while one decided later by the cron part is.
Opening the entry from the bell or the list marks it read.

**Channels.** `Channels[workflow.<event>]=system;browser` in `settings/usernotification.ini.append.php`: the entry in
the list and the bell. There is no `email` by default, because the collaboration mail of a task already goes out; add
`email` to the type's line in the site's own `usernotification.ini` when that mail is switched off.

**Outward.** Chat, SMS and push are the kernel's outward channels. They leave the site only while the kernel switch is
on **and** `[Outward] Delivery` of expworkflow is `enabled`; a bulk run (a package install, a restore, a content job, or a
script listed in `[Outward] BulkScripts[]`, by default `ezpm.php`) never sends. The guard `expWorkflowNotifications::outwardAllowed` is asked
when the message is queued and again when it is sent. An outward text names no person and no title. See "Outward
deliveries" above and the kernel's administrator guide `doc/eng-us/features/6.0/user-notifications-administrator.md`.

**Failure.** A failing notification is logged (class only) and swallowed; the task, timer or gate goes on.

## Importers

`import --from=<source>` turns the settings of an older workflow setup into definitions of expworkflow. Importers only write **draft** versions through the definition store, store every binding **disabled**, and never change a kernel workflow, trigger, event, INI file or state group. An administrator checks the draft in the editor, publishes it and enables the rule. Run `--dry-run` first: it prints the definitions as JSON, the bindings and a report, and stores nothing. Settings no definition can express are listed in the report, not guessed.

| `--from` | Reads |
|---|---|
| `ezapprove` | approval events of the `content/publish/before` workflow (reviewers, sections, languages) |
| `ezwaituntildate` | wait-until-date events and their class/attribute pairs: a waiting stage `scheduled` with a timer on the attribute (fallback `now`), merged into the latest definition bound to the class or a new definition; modify publish date and `eztime` attributes are reported |
| `ezapprove2` | like `ezapprove`, plus quorum, author selection and reviewer edits |
| `oweditorial` | the `Workflows[]` of the OWEditorial settings, with their states and transitions |
| `xrowworkflow` | publish and offline dates of xrowworkflow |
| `hideuntildate` | hide-until-date attributes |

Exit codes: 0 imported or nothing to import, 1 an error, 2 only unsupported settings found. The importers for some sources arrive with later tasks of the change; until one exists, `import` reports `source <name> is not available yet` and exits 1.

<!-- Copyright CJW Network and Exponential Foundation. All rights reserved. -->
