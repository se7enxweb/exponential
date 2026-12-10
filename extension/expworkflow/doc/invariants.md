# expworkflow: invariants of the code

The workflow designer of Exponential, shipped with the kernel since 6.0.15 (its version is the kernel's). The skeleton is
`extension.xml`, `ezinfo.php`, `settings/expworkflow.ini.append.php` and the test setup.

- Tests: `vendor/bin/phpunit --no-coverage --bootstrap extension/expworkflow/tests/phpunit/bootstrap.php extension/expworkflow/tests/phpunit/unit/`.
  The unit tests are kernel-free; database tests (`tests/phpunit/database/`) run in the root suite `expworkflow`.
- New files carry "Copyright CJW Network - Coolscreen.de, JAC Systeme GmbH, Webmanufaktur and Exponential Foundation. All
  rights reserved." without a year; templates carry no copyright.

## Condition transitions

- The condition vocabulary (the tests, their datatype fit, the 20-test cap) lives in `expWorkflowCondition` only
  (`TESTS`, `DATATYPES`, `MAX_TESTS`); the validator reads it from there, and the evaluator and editor must (groups 2 and 3). `doc/index.md`
  ("Definition format") names the same tests; `expWorkflowDocsTest` holds them together. D:add-workflow-condition-transitions/2
- The evaluator is pure and works on prepared facts, never queries. "Or" is two transitions with different `when` to the same stage.

## Binding

Invariants of the binding rules (`expWorkflowBinding`, `expWorkflowBindingResolver`, D:add-workflow-definitions/5):

- The specificity order lives in `expWorkflowBindingResolver::compare()` only: base level, subtree depth,
  qualifier count, priority, lowest id. `doc/index.md` ("Binding") lists the same five keys in the same order;
  `expWorkflowDocsTest` holds them together.
- The resolver works on arrays of facts and needs no kernel; keep it that way.
- Subtree paths are normalised to `/1/2/55/` so a prefix test cannot match `/1/2/5` to `/1/2/55/`.
- A disabled rule never matches; no matching rule means no workflow.
- `resolve()` skips rules whose definition has no published version; `check()` warns once per tied pair and once per
  such rule, enabled rules only. Reading rules from the database is `expWorkflowBindingStore`, never the resolver.
  A tie is reported for equal keys even if the rules cannot overlap (different classes), by design.
- A rule gates one operation (`expWorkflowBinding::OPERATIONS`: `publish`, `delete`, `move`, `hide`,
  `removelocation`, `register`; default `publish`). `matches()` compares it with `$facts['operation'] ?? 'publish'`, so a rule of
  one operation never matches another and `check()` counts ties per operation. An unknown value is refused on save
  (`binding_operation_invalid`). D:add-workflow-content-change-gates/3
- A rule has a start kind: `start_state` empty = publish start, non-empty = state start (`isStateRule()`). It is a
  filter before the five keys (`matches()` compares `$facts['startState'] ?? ''` first), never a sixth key, and ties are
  per operation and start kind. The publish gate passes `startState` `''`, so state rules never act there; only the state
  start (group 3 of the change) passes a state. D:add-workflow-object-state-trigger/2

## Runtime and gate

Invariants of the runtime (`expWorkflowEngine`, `expWorkflowGateDecision`, `expWorkflowDbInstanceRepository`,
D:add-workflow-runtime/2, /3, /5, /13):

- The gate table lives in `expWorkflowGateDecision::decide()` only; it is pure arrays. `doc/index.md`
  ("Runtime and gate") names every outcome; `expWorkflowDocsTest` holds them together. `start` and `submit`
  are performed by the gate, which then decides again.
- Translation join (`expWorkflowJoinHandler`, job type `expworkflow.join`): the engine accepts trigger `join` only with
  `joinEntered` equal to the parent's `entered` and when `expWorkflowJoin::complete()` holds over `childrenOf( id, entered )`
  (reason `source` otherwise; cancelled children do not count). `childFinished()` on the stage effects runs inside the
  fire's transaction and only for a child that became `finished` and has a parent; it enqueues the job (key
  `expwf:join:<parent>:<entered>:<child>`). The handler ends `round ended` for a missing, ended or moved-on parent, ends on
  an incomplete round, and retries `stale` three times, then `retry( …, 'stale' )`. D:add-workflow-translation-join/5
- The submit notice comes only from the gate run that itself started or submitted the instance (outcome `start` or
  `submit` seen in that call). The cron re-run of the same process, and an accepted publish, add none; so a deferred
  publish is announced once.
- Which triggers fire by themselves is decided in one place: `expWorkflowFactTransitions` (map of fact kinds, `isFactKind()`,
  `firstHolding()`; `state` today). The validator (trigger list, queue and cycle checks) and `expWorkflowGateDecision::movedOnAutomatically()` ask it, and the
  engine accepts every fact kind; only the validator's check of the `state` object is specific to `state`. D:add-workflow-object-state-trigger/3, /8
- State starts and moves run as one job type, `expworkflow.check` (`expWorkflowCheckHandler`): payload
  `{instance, stage, entered}` evaluates one instance, `{object, states, user}` starts first, then evaluates every running
  instance of the object. One evaluation per instance re-reads all candidates in definition order under `lockInstance()`
  and fires the first holding transition; a stale fire is a no-op. Level semantics: a fact held on entry or later fires.
  The listener (`expWorkflowStateTriggerListener`) only enqueues, never fires or starts (the engine's own `setState()`
  re-enters it inside the instance transaction) and never throws into the kernel. Facts come through the port
  `expWorkflowContentFacts`; state rules read the object's states, not a version's or language's. The sweep step
  "checks" (watermark `expwf_check_id`, give-up key `check:<stage>`) is the backstop. D:add-workflow-object-state-trigger/1, /3, /5, /5a, /7
- The change gate (`delete`, `move`, `hide`, `removelocation`) has its own table in
  `expWorkflowChangeGateDecision::decide()` (pure arrays, `combine()` for node lists, `statusName()`); `doc/index.md`
  ("Change gates") names every outcome and `expWorkflowDocsTest` holds them together. The publish gate is untouched:
  its table is publish-specific, and the two read stages differently (`published` approves and `closed` refuses a
  change; the publish gate accepts from `closed`). Any change of the table updates the docs section.
  D:add-workflow-content-change-gates/2, /4
- The account gate (operation `register`, event `expworkflowaccountgate` on `user/register` and `user/activation`) has
  its table in `expWorkflowAccountGateDecision::decide()` (pure arrays, `statusName()`); `doc/index.md`
  ("Registration approval") names every outcome and `expWorkflowDocsTest` holds them together. Activation is
  **refused**, not deferred, until the stage is `published`: a refusal returns `STATUS_WORKFLOW_CANCELLED`, which leaves
  the account key and the halted `user/register` memento intact, so the e-mail link still works after approval and
  nothing waits in a kernel process. Disabling (`is_enabled` false) is never refused; `register` disables an enabled
  account without a key. An unknown trigger, or an unknown stage kind on activation, refuses (fail closed); a cancelled instance keeps refusing, no
  second instance starts. Any change of the table updates the docs section. D:add-workflow-registration-approval/1, /3
- The account enabler (`expWorkflowAccountEnabler`, cron part after the publish step) enables an approved account and
  finishes its registration once per instance. Only notes it wrote as the system user without a transition count
  (a comment with the same text is no evidence): `account_enabled`, `account_enabled_pending_finish` (enabled, finish
  open: the next run only finishes), `account_enabled_elsewhere` (link or administrator enabled it; a later disabling
  stands), `account_disabled_before_finish` (not resumed), `awaits_confirmation` (open key under
  `VerifyUserType=email`). Enabling and finishing are retried apart; the status of `finish()` is not read and no lock
  covers parallel runs. D:add-workflow-registration-approval/4, /4a, /4b
- Condition transitions are checked after a save and a rebase: `expWorkflowConditionSaveListener::onVersionStored()`
  (`Listeners[]` `content/cache/version` in `settings/site.ini.append.php`) only enqueues `expworkflow.check`; it never
  fires and never throws. The version checked is the instance's `obj_version`, in the initial language only; a store of
  another version enqueues nothing. The gate's `rebase` path enqueues its own check after the commit. The event name says
  "cache" but it is the only notification after a stored version; the sweep is the backstop.
  D:add-workflow-condition-transitions/5
- `fire()` is a compare-and-set on `stage`, `modified` and `status='running'`, with a random `fire_token`
  read back to tell the winner. `modified` strictly grows (`max( time(), seen + 1 )`).
- Object states are set (`expWorkflowStateSync::setState()`) as the system user (`[Runtime] SystemUserID`) for every transition, restored in
  `finally`; an editor needs no `state/assign` on `wf_*`.
- One running instance per (object, version) has no portable unique index: `start()` inserts, reads the
  running rows by id and cancels its own row if it is not the lowest. Effects run only after that check.
  On MySQL insert and check run under the named lock `expwf_start_<object>_<version>` (D:fix-workflow-runtime-robustness/11).
- Never `save()` an instance from inside the extension: `saveFields( $instance, array( … ) )` names what it writes,
  `clearWaitJob()`/`clearEditVersion()` are compare-and-set on their column. A whole-object save overwrote a
  `process_id` stored by the gate meanwhile. The port `expWorkflowInstanceRepository` has these four methods
  (`lockInstance()` too); a third implementation must add them. D:fix-workflow-runtime-robustness/7
- A decision from a mail link is `fire()` with `via` `mail` and `linkEntered`: only `by` `person`, never with `gate`,
  `linkEntered` must equal the instance's `entered` (else `source`); permission, comment, quorum and veto are a
  person's; history entries (vote and move) say `fired_by` `mail`. The link is claimed through
  `claimMailLink()` inside the same transaction, after the history entry (its id goes into `history_id`); a failed
  claim throws to roll the vote or move back and is refused `already_used`. A vote claims, so the move after the last
  vote does not claim again; a repeat that completes a stuck quorum claims, so a link already used for the vote cannot
  complete it (the inbox can). The claim is an insert that skips duplicates (`INSERT IGNORE` + `ROW_COUNT()`, SQLite
  `OR IGNORE` + `changes()`, PostgreSQL `ON CONFLICT DO NOTHING RETURNING`), never a read first and never a failing
  statement: a failed statement invalidates the whole eZDB transaction. The array repository's `transaction()` rolls
  its rows back on a throw, like the database. D:add-workflow-mail-approval-links/9
- A callback is `fire()` with `by` `callback` and `callbackEntered`: it must equal the instance's `entered`, checked
  before the compare-and-set (else `source`). Inside the transaction, right after the compare-and-set,
  `claimCallback()` inserts one row per (instance, transition, entered) into `expwf_callback` (unique
  `expwf_callback_once`, same skip-duplicate insert as `claimMailLink()`); a failed claim throws to roll the move back
  and is refused `stale` (covers a self-loop re-entered in the same second). History: `fired_by` `callback`, `user_id`
  0, `note` = the caller's note, `job_uuid` = request id; actions run as the system user. A callback transition never
  fires as a person (`by` must be the transition's own trigger). D:add-workflow-inbound-callbacks/7
- A `stale` refusal is never final for a timer or watcher: reload and fire again (three tries, then queue retry).
  Rows end, waits clear, only on `wrong_stage`, `not_running`, `source`, `unknown_transition`. Writers lock the
  instance row before timer rows (`lockInstance()` first in the timer transaction). D:fix-workflow-runtime-robustness/1, /12
- Action job payloads carry `stage` and `entered` (`expWorkflowActionPlanner::origin()`); the handler skips a job whose
  instance was cancelled or left that stage. A new enqueue path of `expworkflow.action` must add `origin()`.
  D:fix-workflow-runtime-robustness/5
- The gate catches engine errors (log, note `gate_error`, `cancel_to_draft`); `isCancelledProcess()` also matches a
  cancelled instance of the version cancelled after the process was created. D:fix-workflow-runtime-robustness/7, /13
- `expWorkflowMigrator` with stage effects (CLI, server function) replaces the stage's timers and refuses a waiting job
  without `done` and `failed` in the target (`stage_incompatible`); the migration source port has `definitionById()`.
  D:fix-workflow-runtime-robustness/2
- The sweep notes `sweep_failed <timer:id|job:uuid> <error class>` (message only in the error log) and gives up at
  `[Runtime] SweepMaxAttempts`; it counts only its own entries (system, user = SystemUserID, no transition), and the tab
  words note codes only for system entries. D:fix-workflow-runtime-robustness/10, /10a, /10b
- An instance carries `operation` and `operationArgs` (JSON). Every publish lookup of the repository
  (`runningForVersion()`, `newestFinishedForVersion()`, `runningForEditVersion()`, `supersededVersion()`, the stage
  publisher's `candidates()`) filters `operation = 'publish'`, so a change instance never acts as a publish gate.
  `runningForOperation()` serves the change gates; `start()` takes `operation`/`operationArgs` in its options.
  `cancel()` calls `versionToDraft()` for `publish` only: cancelling a change instance keeps the published version.
  `operation_args` is NULL on rows of upgraded MySQL tables; read NULL as empty. D:add-workflow-content-change-gates/3
- `expWorkflowVersionApproval` is the read API other extensions use (`forVersion( $objectId, $version )`, states none,
  running, approved, closed, cancelled); its rule for approved mirrors `expWorkflowEngine::isFinal()`: change both
  together. D:add-newsletter-workflow-approval/3

- Pages in preparation: the pass rule lives in `expWorkflowPreparation` only and fails
  closed (both `[PublishGate]` settings, `content_hide` in `AvailableOperationList[]`, gate in `content/hide/before`).
  The release path of `expWorkflowGateType` never changes the version's status (it is published), and a finished
  instance counts for a release only when it belongs to that process. Do not connect the publish workflow to
  `content/hide/before`: its other events expect a publication. A page counts only with its proof row
  (`isPreparedObject()`); the kernel filter `content/show` (edit form, content job `reveal`) is answered by
  `mayShow()`, which fails closed, and the workflow actions `hide`/`unhide` refuse a held release themselves.

## Review options

A repeated vote for the same transition fires when the quorum is already reached (the move after the last vote
failed); `fire()` refuses a person transition as `outdated` when `seenModified` is below `votes_reset`.
D:fix-workflow-runtime-robustness/3, /4

Votes are recorded only through `expWorkflowEngine::fire()` (`vote()`), never by a separate service, so permission,
comment and outdated checks exist once. Votes are serialised per instance by a compare-and-set on the current
`modified` (up to three tries), so two concurrent votes cannot both count 1 and leave a quorum stuck.
`votes_reset` is set on stage entry; a vote older than it is refused as `outdated`. Details: `doc/index.md`
("Review options"). D:add-workflow-review-options/2

## Notifications

`expWorkflowNotifications` (`classes/expworkflownotifications.php`) is the **only** place of this extension that knows
the kernel service `expUserNotificationService`. Never call the service from the runtime, a handler or a template; add
a method to the emitter instead. Callers: `expWorkflowKernelStageEffects::openTask()` (`taskOpened()`, with the item's
approver participants), `expWorkflowTimerHandler` after a successful non-`remind` fire (`timerExpired()`, assignees of
the stage that was left) and the `cancelled` branch of the change gate (`gateRefused()`, the requester). Each call
comes after the existing effect, and the emitter logs and swallows every `Throwable`: a notification must never break
a task, a timer or a gate. It takes resolved user ids (D14b), so it knows no workflow structure.

- **Feature detection.** `available()` is `class_exists( 'expUserNotificationService' )`. On a kernel without the
  service every method returns at once and the extension runs as before; the unit suites pass a recording sender
  (`setInstanceForTest()`), never the real service, because the root autoloader makes the class exist there too.
- **Types.** Five, registered in `settings/usernotification.ini.append.php` and loaded only through the kernel's
  registry: `workflow.task_waiting`, `workflow.registration_waiting` (operation `register`, no object id),
  `workflow.timer_expired`, `workflow.request_refused`, `workflow.submitted` (below). Reference `instance:<id>`, event key `task:<item>`,
  `timer:<row>`, `refused:<process>`, so a repeated emit is one notification.
- **`workflow.submitted` is browser only.** `submitted()` tells the current user (`notifyActor`) "In review: %title" after
  a publish was deferred into review; `Channels[workflow.submitted]=browser` stores the row unlisted, so there is no bell
  entry and no mail. The kernel shows it as a notice on the next page, which is the only place that can answer "what
  happened to my publish" (the redirect after a deferred publish lands on the parent, and a new object has no tab yet).
  Never add `system`: the person just did it, a list entry would be noise.
- **The guard.** `[Outward] Guards[expworkflow]=expWorkflowNotifications::outwardAllowed` is asked at enqueue and at
  send. It is true only while the workflow's own `[Outward] Delivery` is on and the script is not a bulk one
  (`expWorkflowBulk::reason()`). The emitter passes `outward => true` only on that answer: the kernel lets an event
  leave the site only for an explicit `true`, and an error in the guard counts as off. The outward texts name no person
  and no title.
- **No `email` by default.** The channels are `system;browser`: a waiting task already sends the collaboration mail,
  and a second mail for the same task is noise. A site that switches the collaboration mail off adds `email` to
  `Channels[workflow.task_waiting]` in its own `usernotification.ini`.
- No instance removal exists yet; a later purge calls `removeForReference( 'expworkflow', 'instance:<id>' )`.

D:add-notification-channels/14, /14a, /14b, /7

## Actions

Every action runs in a queue worker, also an action whose `isJob()` is false: `isJob()` only says whether the stage
waits for the result. A handler never runs in a web request or inside the instance transaction
(D:add-workflow-jobs-and-timers/2). The contract is `expWorkflowAction`; actions are registered through
`[Actions] List[]` and `[Action_<name>] Class=` (`doc/index.md`, "Actions").

An action that wants fields in the editor implements `expWorkflowActionParameters::parameterFields()` (rows `name`,
`type`: `checkbox`, `radio`, `text`, `tokens`; `options` a list or `@hooks`, `@textAttributes`, `@xmlAttributes`,
`@languages`; `doc/index.md`, "Describing parameters for the editor"). `expWorkflowEditorConfig::build()` sends the
rows; an entry with a parameter no row names, a wrong-typed value or other keys, and an unregistered action, is one raw JSON row saved unchanged.
`label()` is the name shown in the picker.

An action that sends something out of the system declares `isOutward()` and implements `expWorkflowOutwardAction`
(`doc/index.md`, "Outward actions"). **Every outward delivery goes through `expWorkflowOutwardGate`**: never call
`deliver()` or send a request, mail or post from a handler without it, or the switch, the test mode, bulk suppression
and the once-per-recipient ledger do not apply. D:add-workflow-outward-action-safeguards/2

The `newsletter.send` action is the only place expworkflow calls `cjw_newsletter`, and always through
`expWorkflowNewsletterPort` (`expWorkflowCjwNewsletterPort` is the one implementation; the newsletter classes are
named only inside its methods, never at load time). D:add-workflow-newsletter-send-action/2

### Approval mail (`approval_mail`)

- **One recipient per stage entry**: `recipients()` returns `user:<id>:e<entered>`; the key carries `entered`, so the
  ledger sends once per approver and entry. Do not drop the suffix, or a stage entered again never mails again.
  D:add-workflow-mail-approval-links/3
- **One link per offered transition**, minted at delivery for that user's current rights; a transition the user already
  voted for (`ownVote`) is not offered. Nothing to offer is `delivered` with the note "nothing to offer", no mail.
  D:add-workflow-mail-approval-links/4
- **No token in the preview or in test mode**: both use the placeholder `<link>`, mint nothing and read no key; a live
  delivery drops `_preview` from the parameters first. D:add-workflow-mail-approval-links/4
- **Fail closed**: an empty `[MailApproval] BaseURL` or a missing key (unresolvable, shorter than 32 bytes, or equal to
  the callback key) fails the delivery without sending. The failure text never carries the body, which holds the links.
  D:add-workflow-mail-approval-links/5
- **Switch off means no mail**: through `expWorkflowOutwardGate` an off `[Outward] Delivery` sends nothing and leaves a
  history note; the action never calls the mail transport on its own. A disabled or mail-less user is `delivered`
  with a note, not failed (a retry cannot fix it). `repeatSafe()` stays false.
  D:add-workflow-mail-approval-links/1
- **Deciding from the link** is `expWorkflowMailLinkService` (ports `expWorkflowMailLinkPorts`, kernel side
  `expWorkflowKernelMailLinkPorts`): `show()` runs the checks 1–6 of D8 in their order and never asks the engine;
  `decide()` runs them again, then read access, fire right (`available()`), comment rule and `fire()`, all inside
  `asUser()`. Every invalid token, and a missing key, gets one answer; the log port gets a reason code and only
  verified claims, never the token or the address. Any error of a port is one answer (500, `mail_link_error`, log
  reason `error`). D:add-workflow-mail-approval-links/6, /8
- **`asUser()` never touches the session**: the kernel port sets only the `eZUserGlobalInstance_` globals (as
  `expSignInSecondFactor::signInForRequest()`), never `eZUser::setCurrentlyLoggedInUser()`, which writes
  `eZUserLoggedInID` into the session even with `NO_SESSION_REGENERATE`. Code inside still calls it (the state sync
  switches to the system user and back), so `$GLOBALS['eZSiteBasics']['session-required']` is `false` while the work
  runs (`eZSession::start()` then refuses, `set()` writes only the in-memory array) and `eZSession::userID()` is put
  back after. It refuses a live session (the view releases it first) and a gone or disabled user
  (`expWorkflowMailLinkUserException`, answered like D8 row 5). Every `eZUserGlobalInstance_*` global is put back,
  also the ones a nested switch adds. `expWorkflowMailLinkEndToEndTest` holds it: a POST that moves the instance (state
  sync runs), no session started, no new session id, the stored session user unchanged. D:add-workflow-mail-approval-links/6
- **The page** (`expWorkflowMailLinkPage`, view `approve`) calls `releaseSession()` first (`eZSession::stop()`,
  `session-required` false for the rest of the request, `$_SESSION` emptied) and sends its own page without the
  kernel's output. The kernel checks `ezformtoken` of a signed-in session **before** any view, so the form carries that
  session's own token field (only then); it is not a link token. Templates are read from the extension by file path,
  not through the design: the link host may run any siteaccess. D:add-workflow-mail-approval-links/6, /7, /8

## Inbound callbacks (the endpoint)

`expworkflow/callback/<uuid>` is a public view (no policy, `AnonymousAccessList[]`/`PolicyOmitList[]`): treat it as hostile input.

- **Order of the checks lives in `expWorkflowCallbackService` only** (D6): the view, the page and the ports decide nothing. A new check goes into the service, with a row in its test.
- **Uniform refusals.** Same status and same bytes per kind (404, 401, 409, 429); the reason is in the log only. Never add a message, a field or a header that depends on why a request failed (that would tell which instance uuids exist).
- **No secret in the log.** The log line has status, a reason from `expWorkflowCallbackService::REASONS`, the cleaned client address and the instance uuid; never token, signature, body or note, not even on an exception (`logError()` writes the class name only). The address is cleaned (`cleanAddress()`) before any log or limiter sees it.
- **A port failure is a fixed 500** (`expWorkflowCallbackPage::respond()` catches `Throwable`), with no reason in the answer.
- **The view** disables debug, releases the session, sends no cookie and ends with `cleanExit()`. D:add-workflow-inbound-callbacks/6, /9
- **Counting never fails a refusal.** `refuse()` catches a fault of `recordInstanceFailure()` (and of the prune it may draw), so the answer stays the uniform one. The address limit counts IPv4 per address and IPv6 per /64 (`addressBucket()`).
- **Cron and endpoint share a VarDir.** The failure counters live under `<VarDir>/cache/expworkflow/callback-rate`; the cron part prunes them only when it runs with a siteaccess of the same VarDir. `expWorkflowSweep::FAILURE_COUNTER_IDLE` stays two `FAILURE_WINDOW`s (held by a test). D:add-workflow-inbound-callbacks/6
- **`expworkflow/hooks` is callback power.** Whoever may edit webhooks picks the hook (and thus the secret) a callback transition names, and can point a hook at a receiver of their own: that receiver gets the offers and can fire the callback transitions of that hook. Grant the policy like a right to fire those transitions. The callback token key is a reserved secret reference in the hook form, like `[MailApproval] LinkKeyRef`.

## Webhooks

- A hook entry may be a site event, `{"event":"name","scope":"id"}`, registered in `expworkflow.ini` `[SiteEvents]` /
  `[SiteEvent_<name>]` and read through `expWorkflowSiteEvents`; the rules refuse unknown names and a `payload_tpl`
  together with a site event (`hook_tpl_site_event`). D:add-newsletter-subscriber-webhooks/3
- A secret is configuration: `[Webhook] Secrets[<ref>]` (shipped empty, set in the secrets override) or `env:<VAR>`;
  never the database. An unresolvable secret ends the delivery `fail`, never sent unsigned; the value is masked
  (`***`) in every log line and excerpt. D:add-workflow-webhooks-and-importers/3
- `env:<VAR>` reads only variables whose name starts with `[Webhook] SecretEnvPrefix` (default `EXPWF_`, set in an
  override, not in the secrets override) and is longer than the prefix; any other name resolves to nothing, and saving
  a hook with such a name is refused (`hook_secret_env_not_allowed`). Without this a hook author could read any
  process variable (database or cloud credentials) into a signature. D:fix-workflow-security-hardening/1
- Refused address ranges are an explicit table, `expWorkflowHttpSender::DENIED_RANGES`, checked in addition to the
  `filter_var` flags (which accept some of them; measured on PHP 8.5): `100.64.0.0/10` (carrier-grade NAT),
  `192.0.0.0/24`, `198.18.0.0/15`, `64:ff9b::/96` (NAT64), `2002::/16` (6to4). An IPv4-mapped IPv6 address is checked
  as its IPv4 address; a host in `PrivateHosts[]` stays exempt. Own table instead of `FILTER_FLAG_GLOBAL_RANGE`: it is
  the same on PHP 8.2–8.5. D:fix-workflow-security-hardening/2
- Address rules run on save and before every send: `https`, or `http` on loopback only with `AllowLoopbackHttp`;
  resolved addresses public unless the host is in `PrivateHosts[]`; the address is pinned for the request; redirects
  never followed (3xx is a failed attempt). Stricter than the build spec on purpose: the logged response excerpt
  would otherwise be a request-forgery channel. D:add-workflow-webhooks-and-importers/4

## expai facts (measured in `extension/expai`, D:add-workflow-integrations/7)

- `expAiTranslationSync` writes every result with `expAiDiff::writeDraft()`, whose draft comes from
  `expAiContentWriter::draftFor()` and `createNewVersionIn( $language )`: the draft's initial language is the target
  language. It is logged in `expai_draft_log` with source `translation`, no publish operation runs, and no ezpEvent
  follows. The gate never sees such a draft; the sweep step "translation drafts" brings it there (watermark
  `expwf_translation_draft_id`).
- `plan()` translates from the **published** version, so `expai.translation.check` defers until the instance's
  version is published. The applier of `expai.draft` is `Appliers[expworkflow_draft]` in `expai.ini`.
- `expAiApprovalCheck` does not know the gate; that change belongs to the package `se7enxweb/expai`.

## Admin editor

The editor (`expworkflow/edit`, `design/admin4/javascript/expworkflow_editor.js`) runs under a strict CSP
(D:add-workflow-admin-ui/2, /4):

- No inline `style` attributes. A stage colour is set with `setProperty( '--expwf-stage-color', … )` on the element and
  read by the stylesheet; edge labels are positioned with `style.setProperty( 'left'|'top', … )`.
- No `innerHTML` with data, no `<select>`, no `type=color`, no `eval`. Choices are radio groups and checkboxes; DOM is
  built with `createElement` and `textContent`. Texts come from `t( 'key' )`, with a label in `edit.tpl`.
- Parameter option lists named `@…` are resolved in the editor's `paramOptions()` (`@hooks`, `@languages`, `@textAttributes`,
  `@xmlAttributes`, `@stageTransitions`); `@stageTransitions` is the person transitions of the open stage, id as value, name
  as text, and an empty list shows `param_no_transition` (D:add-workflow-mail-approval-links/10).
- The canvas is AntV X6 3.1.8, called only from `expworkflow_canvas.js` (`expworkflowCanvas.create()`); the editor never
  touches X6 and the stylesheet is `vendor/x6/x6.css` (vendored, `autoInsertCSS=false`, so X6 injects no `<style>`).
  Two vendor patches keep it CSP-safe; `build/x6/fetch.sh` reproduces the files from the pinned tarball, each patch must
  hit exactly once, `expWorkflowX6VendorTest` guards hashes, patches and hazard counts.
  D:migrate-workflow-canvas-to-x6/1, /2, /8
- Cell keys are internal (D:migrate-workflow-canvas-to-x6/4): a node key is the editor's node key, an output port is
  `p<n>` (one per transition, in the order of `model[key].transitions`, never the renamable transition id), the input
  port is `in`, edge cell ids are internal and carry `{ node, port }` of the source as data. A label sits at the middle of
  its edge; opposite edges are offset apart (`labelOffset()`, /13).
- Panel completeness (D:add-workflow-condition-transitions/7): every trigger has its fields in the panel, so a stored
  definition can be fully edited without the JSON. The condition rows (test, attribute or class as radio groups, "Add
  test" disabled at `max`) take their vocabulary from the editor config (`conditionTests` = `expWorkflowCondition::TESTS`
  and `DATATYPES`, `max` = `MAX_TESTS`, `classAttributes`, `classes`); `convert.conditionAttributes()` applies the
  datatype filter. The condition vocabulary stays in `expWorkflowCondition`: neither the editor nor the content tab
  holds a copy of the tests, the datatypes or the cap. The content tab lists unmet tests from
  `expWorkflowCondition::unmet()` (`waitsFor`, kind `condition`).
- External callback trigger (D:add-workflow-inbound-callbacks/11): the sixth trigger (`by: 'callback'`, fields `hook`
  and `expires`). `switchTrigger()` starts it with `hook: ''` and `expires: 'P7D'`, so the validator reports the missing
  hook; the panel shows the hooks of the editor config (`@hooks`) as radios and the expiry as a text field, with no
  person options, and says "Create a webhook first." when the list is empty. The arrow colour is the CSS custom
  property `--expwf-by-callback`; the legend, the label map and `edit.tpl` carry the sixth entry. There is no palette
  button, as for the condition trigger: the segment control of the panel switches to it.
- Join trigger (D:add-workflow-translation-join/9): the seventh trigger (`by: 'join'`, key `languages`, locales). The
  panel shows the content languages of the editor config (`conf.languages`, `{ locale, name }`) as checkboxes and no
  person options; `switchTrigger()` starts it with `languages: []` (the validator reports `join_no_languages`), the
  converter keeps the key like any other. Arrow colour `--expwf-by-join`; legend, label map and `edit.tpl`
  (`by_join`) carry the entry. No palette button; the segment control switches to it.
- Undo and redo (D:migrate-workflow-canvas-to-x6/6): a stack of JSON snapshots of `currentDefinition()` (deduplicated,
  capped), restored through `loadDefinition( snapshot, true )`; X6 History is not used. Selection is editor state, the
  canvas only marks it (`expwf-selected`, `expwf-edge-selected`, `expwf-has-finding` on the cell views).
- The stage box is owned by the editor and mounted once (D:migrate-workflow-canvas-to-x6/7): the shape `expwf-stage`
  returns the same element for a cell and has no `effect`, so `render()` changes children of that element and focus
  survives. DOM is built with `createElement` and `textContent`; buttons in the box stop `mousedown`/`touchstart`.
- Touch (/9): pinch zoom 0.2 to 2, 24 px ports and arrow head under `(pointer: coarse)`, a long press (500 ms) opens the
  in-page remove menu, because iOS sends no `contextmenu`. The overview host is `#expwf-overview` (class `expwf-map`,
  not `expwf-overview`: that is the root class of the overview page). Colours only in `expworkflow.css` through tokens;
  none in JS (`stroke: currentColor` is a value, not a colour).
- Bindings are saved at once through `expworkflow::bindingSave|bindingToggle|bindingDelete`, not with Save or Publish.
- The binding panel has a radio group "Gates" (`publish` first and preselected, then `delete`, `move`, `hide`,
  `removelocation`); the choice travels as `operation` in `bindingSave`, and `expWorkflowOverview` lists it per rule. The rule chip names the operation only when it is not `publish`, so rules written before the
  field keep their text. A hint under the group says a `published` stage approves a held operation and a `closed` stage
  refuses it. D:add-workflow-content-change-gates/10
- `register` is the sixth choice of that group (after `removelocation`, `BINDING_OPERATIONS` in the editor). Its hint
  differs (`binding_operation_register_hint`): a `published` stage enables the account, a `closed` stage keeps it
  disabled; the rule chip names it like any non-publish operation. D:add-workflow-registration-approval/6
- Names from `ezjsc::search` arrive encoded by `htmlentities()`; `decodeEntities()` decodes them with a copy of PHP's
  HTML 4.01 table (no HTML parsing). `expWorkflowEditorEntityTableTest` holds the copy to PHP's table.
  D:fix-workflow-designer-followups/3
- Layout on load: `toGraph()` applies `spread()`, which multiplies the stored x of stages in one row by
  `( BOX_WIDTH + LABEL_GAP ) / d` when their closest centre distance `d` is below that (220 + 140); order and y stay,
  repeating it changes nothing, the default grid uses `COL_STEP = 360`. The snapshot is taken after loading, so a spread
  layout is not unsaved. The canvas shows a label of more than 22 characters as 21 plus an ellipsis (`labelText()`);
  the panel keeps the full name. D:fix-workflow-browser-findings/1
- Discard empties the findings list and resets the count; an undo or redo step (`stepTo()`) empties the list but leaves
  the counter line as it was. D:fix-workflow-browser-findings/2
- Action labels are translated in `expWorkflowEditorConfig::forIdentifier()` with `ezpI18n::tr()`, context
  `extension/expworkflow/action` (`label()` stays English; `ACTION_LABELS` lists the six shipped ones, guarded by
  `expWorkflowUiTextsTest`). Another extension translates its own action labels in that context.
  D:fix-workflow-browser-findings/8
- `formatDue()` shows due times in a test run through `Intl.DateTimeFormat` with the page's
  `document.documentElement.lang`. D:fix-workflow-browser-findings/9

Panel completeness (editor):

- Review options appear in the panel only for person transitions leaving a `waiting` stage (`quorum.min`, `veto`,
  `author_selects` {`from_groups`, `min`, `max`}, `reviewers_may_edit`); `expworkflow_convert.js` `fromGraph()` drops
  empty `quorum` and `author_selects`. Min above max is a server finding mapped to the transition.
- `switchTrigger()` rewrites a transition to another `by` and keeps only id, name, from, to and actions; job is
  disabled unless the source stage runs a job action in `on_enter`.
- Stage `description`: text, at most 200 characters, validator finding `stage_description_invalid`; shown in the box and
  in the content tab.
- Object state trigger: its fields (group radios, then state radios) are in the transition panel; the own stage group
  is left out of the group choices (`ownStateGroup` from the editor config), a notice shows when no usable group is
  left. The binding form's start choice posts `start_state` only for "when the object gets a state". Same CSP rules
  (radio groups, literal `t( 'key' )`). D:add-workflow-object-state-trigger/10
- Object states: `expWorkflowEditorConfig::build()` sends `stateGroups` (`usableStateGroups()` leaves out `ez…`
  groups); the definition's `state_group` is empty for the workflow's own group `wf_<identifier>`. The kernel is read
  only in `forIdentifier()`, `build()` stays pure.
- Header, tools, findings, versions: `build()` sends `versions`, `published` and `running` (instances per version);
  `forIdentifier( $identifier, $version )` marks a version other than the default pick `readOnly`. `isDirty()` compares
  `JSON.stringify( currentDefinition() )` with the loaded snapshot, so it needs no change flags. `renderFindings()` lists
  the validate answer, `renderVersions()` the versions (`[Editor] VersionListLimit`). `expWorkflowDefinitionStore::deleteDraft()`
  refuses published, archived, referenced and only versions in one transaction. `expWorkflowMigrator::move()` re-pins
  each instance in one transaction after `expWorkflowMigrationSource::lockDefinition()` (`FOR UPDATE` on MySQL, as in
  `deleteDraft()`); a target that is gone is refused `definition_gone`. The open draft has a delete button too; after
  deleting it the editor loads `expworkflow/edit/<identifier>`.
- Read-only version: the graph is created with `interacting: false` (no drag, connect, arrow head, long press or Delete
  key; panning and the overview stay) and the box selects its stage itself; boxes have no remove buttons, binding
  switches are disabled, remove and add are left out. D:migrate-workflow-canvas-to-x6/10
- Action entries: the editor writes `{ action, params: { … } }`; validator and runtime read params through
  `expWorkflowActionPlanner::entryParams()` (flat keys too, `params` wins). Never read `$entry` minus `action` directly.
- Selection: the editor handles the empty-canvas click (`onBlank`) and Escape itself. Panel writes redraw the stage that
  owns the target (`ownerOf()`), not the current selection: a change event fires on blur, after a click elsewhere
  selected another stage.
- Label keys are literal (`t( 'kind_waiting' )`, maps in `kindLabel()`, `byLabel()`, `recipientLabel()`): the catalogue
  guard finds only literal keys. `remind.to` is a radio with `free: true`, a text field for `user:<id>`/`group:<id>`.
- Keyboard and targets (D:fix-workflow-editor-usability/1, /2, D:migrate-workflow-canvas-to-x6/11): "Leads to"
  (`leads_to`, type `target`) is no stored key; it reads the connection of the transition's port from the canvas and
  changes it with `cv.connect()`, so the canvas is the one truth for `to`. The stage box (`expwf-stage-holder`, not
  rebuilt by `render()`) carries `tabindex`. One `keydown` listener on the canvas, capture phase, registered before the
  graph exists, handles Enter, Delete, `+`, `-`, `0` and stops the event; X6's Keyboard plugin is not used. A stage is
  removed only through `confirmRemoveStage()`.
- Requests (D:fix-workflow-editor-usability/3): Validate, Save and Publish run through `exclusive()` (one at a time,
  buttons disabled until the answer); binding chips hold their controls while their request runs; `runTest()` shows
  only the latest answer. `updateButtons()` keeps everything disabled while `busy`.
- Leaving (D:fix-workflow-editor-usability/4): `beforeunload` on `options.window` while `isDirty()`; the editor's own
  `navigate()` sets `leaving` so the browser does not ask twice. The version links ask in the page while dirty.
- Focus and dialogs (D:fix-workflow-editor-usability/5): `renderPanel()` notes the focused control by a key (field
  `data-expwf-field`, tag, type, value, button text) and focuses the matching one after the redraw. Confirmations go
  through `makeDialog()`: `aria-labelledby`, Escape closes, the focus starts on the keeping button (the first one
  destroys) and returns to the opener.
- The api client (`expworkflow_api.js`) keeps English fallbacks; editor and tab hand it their translated texts with
  `setLabels()`.

Cancel and ended instances:

- `expWorkflowEngine::cancel( $instance, $definition, $userId, $comment )` is a compare-and-set to status `cancelled`
  on the same stage (`keepEntered`), inside the repository transaction: history kind `cancel`, then `cancelTimers()`,
  `cancelJob()` (only with a wait job), `closeTask()` and `versionToDraft()` on the stage effects. It refuses with
  `not_running` or `changed`. It raises no event, runs no action, leaves the object state alone, and the caller decides
  who may cancel.
- The server function `cancel` runs with policy `none` (registered user and form token still required), checks
  `canRead()` on the object and answers "not found" otherwise, then `mayCancel()`: `expWorkflowPermission::canCancel()`
  is true for `expworkflow/cancel` covering the facts (`objectFacts()` plus `workflow`) or for the `creator_id` of the
  instance's version while it is draft or pending; a missing version has no author. Otherwise "You may not cancel this
  workflow." `design` does not cancel. The tab (`instanceRow()`) and the dashboard compute `canCancel` per row/card
  with the same rule. The CLI `cancel` runs as the system user. D:fix-workflow-security-hardening/4
- The tab reads ended instances with `expWorkflowInstanceRepository::endedForObject()`, ordered by `modified`,
  limited by `[ContentTab] EndedInstanceLimit`; a row whose definition version is gone is skipped.

Inbox:

- `expWorkflowTaskLogic::title( $contentName, $stageName )` builds "<content> – <stage>" and drops an empty part with
  its separator; the handler's `title()` loads the instance and the definition version of the item and falls back to
  the stage id. The handler's `names()` supplies `workflow_name` and `stage_name` to the line and full templates; it is
  read once per item object (a `WeakMap`, the handler is cached across items) and an unreadable definition body falls
  back to the stage id.
- `expWorkflowCollaborationHandler::createTask()` creates the approver links before the author link. The kernel allows
  one link per participant, so an author who is also an assignee is an approver; do not swap the order.
- The inbox counts "waiting for me" through the kernel hook `inboxIsApprover()` (`expWorkflowCollaborationHandler`),
  which answers from the viewer's participant link role and `false` for a notify item. Without it the kernel's creator
  rule would count an author who is also an assignee as "waiting for others" although the task page offers them the
  decision. The count follows the link role, the page the policy and transition roles; they differ only where those
  disagree. D:fix-workflow-browser-findings/3
- The task page (`collaboration/handlers/view/full/expworkflow.tpl`) has a comment form next to the transitions
  (`CollaborationAction_Comment`, handler `comment()`): shown while the item is open, recorded in the history without
  a stage change; permission, open item, current stage and an empty comment are checked by the handler, not the
  template. D:fix-workflow-browser-findings/4

## Reviewer edits and the kernel rule behind them

Only the creator of a draft may edit it and nobody may edit a pending version (kernel `findEditVersion()`). Reviewer
edits therefore never touch the pending version: `expworkflow/revieweredit` copies it into a new draft owned by the
reviewer and records it in `expwf_instance.edit_version`; the gate rebases the instance onto the copy and archives the
old version (`cancel_superseded`). Do not "simplify" this into changing `creator_id` of the pending version: that
erases the author and cuts their access to their own version. No kernel change is allowed for this extension.
A recorded copy that is gone (no such version, or archived) is released by `start()` (`copyGone`, `clearEditVersion()`);
a draft or pending copy (a publish under way) keeps blocking. D:fix-workflow-runtime-robustness/8a

## Edit lock

Invariants of the stage edit lock (`expWorkflowEditLockRule`, `expWorkflowEditLock`, `expWorkflowKernelEditLock`):

- **The filter never grants.** `content/edit/access` returns `false` or the incoming value unchanged, never `true` for
  an incoming `false`. The rule itself (`expWorkflowEditLockRule::allows()`) is kernel-free and works on arrays; the
  listeners only gather facts.
- **The system user is exempt** from the publish row of the gate, or an approved publish would be refused by
  the stage it just left.
- **Fail open on errors, one instance at a time.** An unreadable definition or an error in one instance logs and leaves
  the decision as it was; it does not switch off the lock of another instance.
- **No cache, no static state** in listener or handler: one indexed query per check.
- **Web requests only.** The listener is under `[Event] Listeners[]`, not `[RunnableSettings] Listeners[]`: cron and
  queue processes are not edit views, and their publishes still pass the gate row. See `doc/index.md`, "Edit lock".
- **No kernel change.** The only hooks are the `content/edit/access` listener and the gate row; the kernel has no
  publish filter and none is to be added. See also `doc/index.md`, "Edit lock".

## Editorial dashboard

- A drop of a card fires only when exactly one transition the viewer may fire leads to the column and it needs no
  comment; `expworkflow_board.js` then clicks that transition's button. Do not post `fire` from the board script: the
  button carries the seen `modified` and runs through `expworkflow_tab.js` like a click (D:add-workflow-designer-completion/15).
- Every other column of the card's board takes the drop (`dropEffect` `move`); `onDrop()` refuses and says why. With
  `none` the browser drops the event and the refusal message never shows. D:fix-workflow-designer-followups/1
- `expWorkflowDashboardBoard::SWATCHES` is the editor's `SWATCHES` list; `expWorkflowDashboardBoardTest` holds them together.
- The tab script marks the instance box or card of a running request with `aria-busy="true"` and disables all its action
  buttons; the board then answers a drop with `drop_busy` (D:fix-workflow-editor-usability/8, /9). The message of a
  successful action is kept in `sessionStorage` (`expwf-tab-result`, passed in by the boot, every access in `try`) for
  the reload; a failure offers a reload. A focused text field in a draggable card sets `draggable="false"` until it
  loses the focus.
