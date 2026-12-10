# Installation

1. Add `expworkflow` to `ActiveExtensions[]`. Actions, timers and job watching need the extension expqueue (se7enxweb/expqueue); expai and cjw_newsletter are optional and only used by the actions that name them.
2. Create the tables, once per siteaccess (the command is idempotent and also upgrades older tables):
   `php extension/expworkflow/bin/php/install-schema.php -s <siteaccess>`.
   Options of `install-schema`:
   - `--install`: create the missing tables, columns and indexes (the default).
   - `--check`: only report what is missing and change nothing; use it in monitoring (exit code 1 when incomplete).
   - `--print=<engine>`: print the SQL of `mysql`, `postgresql`, `sqlite` or `oracle`.
   - `--write-files`: rewrite `share/db_schema.dba` and `sql/*/schema*` (development only).
   Then `php extension/expworkflow/bin/php/install-gate.php -s <siteaccess>` puts the publish gate event at the end
   of the `content/publish/before` workflow (creating group, workflow and trigger when there is none); it is
   idempotent. With `[PublishGate] ReviewRelease=enabled` (the default) it also puts the gate into the
   `content/hide/before` workflow (its own workflow "Editorial workflows: release", or at the end of an existing one),
   where it reviews the release of a page in preparation (`doc/index.md`, "Pages in preparation"). `--check` only
   reports (gate missing or twice in either trigger, workflow system user, `AvailableEventTypes[]`, `content_hide`
   missing in `AvailableOperationList[]`), exit code 1 on a problem.
   To hold deleting, moving, hiding or removing locations as well, run
   `php extension/expworkflow/bin/php/install-gate.php -s <siteaccess> --operations=delete,move,hide,removelocation`
   (any subset). It puts the change gate event into the `content/<operation>/before` workflow, creating the trigger
   with a workflow in the group "Editorial workflows", or appending the event to the workflow an existing trigger
   runs; idempotent, and a failing operation does not stop the others (exit code 1). Without `--operations` only the
   publish gate is installed. This is an explicit step, not part of an upgrade, and it is not enough alone: the kernel
   calls an operation through the operation handler only when `workflow.ini` lists it, so also add, per operation, to
   `settings/override/workflow.ini.append.php` (or the INI of the site extension)

   ```
   [OperationSettings]
   AvailableOperationList[]=content_delete
   AvailableOperationList[]=content_move
   AvailableOperationList[]=content_hide
   AvailableOperationList[]=content_removelocation
   ```

   and clear all caches. The extension does not ship these lines (opt-in): the kernel's own list ships
   `content_publish` only, and a trigger without its list entry never runs. Plain `install-gate` and `--check` also
   report every change operation that has a binding rule (enabled or not) or an installed gate, as installed once,
   missing (`gate-missing:<operation>`), twice (`gate-twice:<operation>`) or without the list entry
   (`operation-unavailable:<operation>`); an operation without the gate is carried out at once, whatever its rules say.
   To hold new accounts until a workflow approves them (registration approval, `doc/index.md`), run
   `php extension/expworkflow/bin/php/install-gate.php -s <siteaccess> --operations=register` (it may be combined with
   the other operations in one list). It puts the account gate event into the workflows of two triggers,
   `user/register/before` and `user/activation/before`, each idempotent; `--check` reports both
   (`gate-missing:register`, `gate-twice:activation`, `event-type-unavailable`). The kernel runs `user/register`
   without a list entry, but the activation view runs its trigger only when `workflow.ini` lists the operation, so add
   `AvailableOperationList[]=user_activation` (reported as `operation-unavailable:activation`) and clear all caches;
   without it the emailed activation link would enable an account the workflow still holds. The cron part must run
   (see "Registration approval" below): it enables the approved accounts. The gate reads `VerifyUserType` and sits
   beside the kernel's group approval; how they combine is in "Registration approval" below and in `doc/index.md`.
   Rollback: first cancel the held instances (`cancel`), then remove the change gate event from the workflow of the
   trigger (kernel workflow admin, or delete the trigger when the workflow has nothing else) and remove the
   `AvailableOperationList[]` line. Removing the event first leaves the kernel's deferred process behind, which may
   resume the stored operation (a delete, a move) on the next cron run.
3. The tables do not arrive with a release: run the command once per siteaccess after each deployment,
   as for expqueue.
4. Regenerate the autoloads and clear all caches (`rm -f var/cache/ini/*.php`, then `php bin/php/ezcache.php --clear-all`).

## Policies and the designer

The admin pages (list, editor, content tab, overview) need four policy functions of the module `expworkflow`.
Give them in the role of each group, as for any module:

| Policy | Allows | Limitations |
|---|---|---|
| `expworkflow/design` | the pages list, edit and overview in the setup menu, and every server function of the designer (validate, save, publish, duplicate, archive, move, bindings) | none |
| `expworkflow/transition` | firing a person transition from the Workflow tab | workflow, transition, class, section, subtree |
| `expworkflow/start` | starting the bound workflow for one's own draft from the tab | workflow, class, section, subtree |
| `expworkflow/cancel` | cancelling a running instance from the tab or the editorial dashboard | workflow, class, section, subtree |

The pages talk to the server through `ezjscore/call`. The caller therefore also needs the policy `ezjscore/call`:
either unlimited, or limited to the `FunctionList` value `expworkflow`, which `settings/ezjscore.ini.append.php`
of the extension registers (`[ezjscServer] FunctionList[]=expworkflow`). Without it the designer's requests are
refused although the page opens. Every server function then checks `expworkflow/design` (or `transition`/`start`/`cancel`
and the author rule for the tab and the dashboard) itself, so `ezjscore/call` alone gives no access.

`expworkflow/design` does not allow cancelling. A running instance can be cancelled by a holder of
`expworkflow/cancel` whose limitations cover the instance's workflow and content, or by the author of the instance's
version (its creator) while that version is not published (draft or pending). Approvers reject through the stage's
transitions. Both ways also need read access to the content.

## Workflow system user

The runtime sets object states as a system user, so a timer at night or a reviewer without `state/assign` still
moves the state. The user id is `[Runtime] SystemUserID` in `expworkflow.ini` (default `14`, the administrator of a
fresh installation). `install-gate --check` reports a missing system user as an error; set the id in an
`expworkflow.ini.append.php` of the siteaccess.

## Queue workers and cron

Actions, job watching and timers run as expqueue jobs: an expqueue worker is a requirement:
either the expqueue cron part (`php runcronjobs.php -s <siteaccess> -q expqueue`) or `extension/expqueue/bin/php/work.php`
as a service; without any worker only the publish gate works. The sweep that catches
lost timers and watchers is the cron part `expworkflow` (`cronjobs/expworkflow.php`), every minute:

    * * * * * cd <root> && php runcronjobs.php -s <siteaccess> -q expworkflow

State starts (a binding rule with a start state) and `by: state` transitions need the queue workers as well: the
assignment of a state only queues the job `expworkflow.check`. Without a worker nothing starts; transitions of running
instances are still caught by the cron part, starts are not.

The cron part does nothing and says so when the tables or expqueue are missing. Tuning: `[Runtime] CronSweepLimit`, `SweepGrace`, `SweepMaxAttempts`.

**Registration approval.** The same cron part also enables approved accounts (the account step, after the publish
step): an account whose `register` instance reached a `published` stage is enabled and its registration finished. It acts
as the system user (`[Runtime] SystemUserID`, see "Workflow system user"). Without the cron part an approved account stays
disabled. With `VerifyUserType=email` and an open account key it only notes `awaits_confirmation` and waits for the
applicant's click. The kernel's group approval (`expuserapprove` on `content/publish`) is separate and may hold the same
account: both must approve. `CronSweepLimit`, `SweepGrace` and `SweepMaxAttempts` apply to the account step as well
(`doc/index.md`, "Registration approval").

## Webhook secrets

A hook names its secret by reference. The value is configuration, never stored in the database:
`[Webhook] Secrets[<ref>]=<value>` in `expworkflow.ini`, set in a secrets override (an extension that is not in
version control and is activated first, so it wins), or `<ref>` written as `env:<VAR>` to read the process
environment. The shipped `Secrets[]` is empty. A reference that resolves to nothing fails the delivery; nothing is sent
unsigned. Format of a reference: `[A-Za-z0-9_.:-]`, 1 to 60 characters.

`env:<VAR>` reads only variables whose name starts with `[Webhook] SecretEnvPrefix` (default `EXPWF_`; set it in an
ordinary override, it is not a secret). An empty value switches `env:` references off, so only `Secrets[]` is used.
Hooks that use an `env:` name outside the prefix stop delivering after an upgrade: rename the variable (for example
`CRM_TOKEN` to `EXPWF_CRM_TOKEN`) and the reference, or set the prefix to fit.

## Approval from the mail

The action `approval_mail` (`doc/index.md`, "Approval from the mail") needs three things beyond the action itself:

- **Schema.** Table `expwf_mail_link`: run `php extension/expworkflow/bin/php/install-schema.php -s <siteaccess>` for
  each siteaccess database after the upgrade.
- **Key.** `[MailApproval] LinkKeyRef` names a random key of at least 32 bytes, kept like a webhook secret: in
  `[Webhook] Secrets[<ref>]` of the secrets override or as `env:<VAR>` (with the `SecretEnvPrefix` rule above). It must
  differ from the callback key `[Callback] TokenKeyRef`. Without a usable key the delivery fails and nothing is sent.
- **`BaseURL`.** `[MailApproval] BaseURL` is the absolute site address (scheme and host) the links start with; empty
  means nothing is sent. `LinkLifetime` (hours, 72) and `MaxRequestsPerMinute` (20) have working defaults.

The mail is outward: it is only sent while `[Outward] Delivery=enabled`.

## Inbound callbacks

A `callback` transition (`doc/index.md`, "Inbound callbacks") needs four things. The endpoint answers 404 only while `Enabled` is off or `TokenKeyRef` gives no usable key; an empty `BaseURL` only means no URL is offered, and a missing `expwf_callback` table shows when a callback fires (500), not as a 404.

- **Schema.** Table `expwf_callback`: run `php extension/expworkflow/bin/php/install-schema.php -s <siteaccess>` for each siteaccess database after the upgrade.
- **Key.** `[Callback] TokenKeyRef` names a random key of at least 32 bytes, kept like a webhook secret: in
  `[Webhook] Secrets[<ref>]` of the secrets override or as `env:<VAR>`. It must differ from every hook secret and from
  `[MailApproval] LinkKeyRef`; a key that equals a hook secret makes the delivery leave out the offers and the endpoint refuse.
- **`BaseURL`.** `[Callback] BaseURL` is the absolute site address (scheme and host) the offered URLs start with; empty means nothing is offered.
- **Switch.** `[Callback] Enabled=enabled`, set per installation in an override. Limits: `ClockSkew`, `MaxBodyBytes`, `MaxRequestsPerMinute`, `MaxFailuresPerInstance`, `FailurePruneOneIn`.

The rate limits count in files under `<VarDir>/cache/expworkflow/callback-rate`; without the kernel's rate limiter there
is no per-address limit and the log says so. The cron part `expworkflow` deletes used callback rows after 94 days (an expiry of at most 90 days from the epoch can be up to 93 from a real date, plus a day). The same part deletes the per-instance failure counters in the rate directory once they have been idle for two 15-minute windows.

## Upgrading

After upgrading to the version with outward safeguards, run `php extension/expworkflow/bin/php/install-schema.php -s <siteaccess>` for each siteaccess database (table `expwf_outward`, column
`expwf_delivery.outcome`), then enable `[Outward] Delivery`: it ships as `disabled`, so webhooks and every later outward
action stay silent until you set `Delivery=enabled` in an `expworkflow.ini.append.php` of the siteaccess. The overview
section "Outward deliveries" shows the current state.

After upgrading to the version with site event webhooks, run `php extension/expworkflow/bin/php/install-schema.php -s <siteaccess>` again for each siteaccess database to add the column `expwf_delivery.event` (varchar 100, default empty; the delivery log and the test button show and write it). The change is additive; run it before the release goes live.

After upgrading to the version with approval mails, run `php extension/expworkflow/bin/php/install-schema.php -s <siteaccess>` again for each siteaccess database (table `expwf_mail_link`).

After upgrading to the version with inbound callbacks, run `php extension/expworkflow/bin/php/install-schema.php -s <siteaccess>` again for each siteaccess database (table `expwf_callback`); on the server run it for each productive siteaccess after the deploy, before callbacks are enabled.

After upgrading to the version with change gates, run `php extension/expworkflow/bin/php/install-schema.php -s <siteaccess>`
for each siteaccess database to add the operation columns (`expwf_binding.operation`, `expwf_instance.operation`,
`expwf_instance.operation_args`, index `expwf_instance_op`). Existing rules and instances read as `publish`. Run it **before** the release goes live: until then every publish
lookup filters on the missing column and the publish gate ends in `gate_error`.

After upgrading to the version with the object-state trigger, run the same `install-schema.php -s <siteaccess>` for each
siteaccess database to add `expwf_binding.start_state` (default `''`; existing rules stay publish rules). The change is
additive; old code never reads the column, but the new code reads and writes it, so run it **before** the release goes live. D:add-workflow-object-state-trigger/11

After upgrading to the version with the translation join, run the same `install-schema.php -s <siteaccess>` for each siteaccess database to add `expwf_instance.parent_id` and `expwf_instance.parent_entered` (default `0`) and the index `expwf_instance_parent`. The change is additive; existing instances read as having no parent. Run it **before** the release goes live, because the new code writes both columns on every insert. D:add-workflow-translation-join/3

Webhook secrets read from `env:` must be renamed to start with `[Webhook] SecretEnvPrefix` (see "Webhook secrets").

Cancelling a running instance needs the policy function `expworkflow/cancel` (see "Policies and the designer");
`expworkflow/design` no longer implies it. Grant `expworkflow/cancel` by hand to the editorial roles that should
cancel; no migration adds it. Roles with `*/*` (Administrator) keep it, and authors can still withdraw their own
unpublished version without it.

## Rollback

0. Before going back to code older than the object-state trigger, disable or delete every rule that has a start state: older
   code ignores `expwf_binding.start_state` and would run such a rule as a publish rule.
0a. Before going back to code older than the condition trigger, unpublish every definition that has a `by: condition`
   transition: older code does not know the trigger and reports it as invalid. Clear all caches after deploying the
   newer code too, so the new `content/cache/version` listener is registered.
1. Let no instance wait in a waiting stage: look at them with `show.php --object=<id>`, fire or cancel them.
2. Remove the gate event from the workflow of the `content/publish/before` trigger in the kernel's workflow admin,
   and the `content/hide/before` trigger with its workflow "Editorial workflows: release". A page release the gate
   holds is dropped when its process is removed; the page stays hidden.
3. Deactivate the extension and clear all caches.

Step 1 is mandatory. What happens to a publication still waiting at the gate when step 2 removes the gate was
measured on a throwaway database (`expWorkflowGateTypeTest`, 01.12.2026); it depends on how the event is removed:

- **In the workflow admin** (edit the workflow, remove the gate event, Store): Store deletes every waiting kernel
  workflow process whose event is gone. The kernel's `workflow.php` cron script therefore never picks the
  publication up again: the version stays **pending for good**, neither published nor back to draft, the object
  keeps its previous published version, and nobody is told. Its operation mementos stay behind in
  `ezoperation_memento`.
- **Any other way** (deleting the `ezworkflow_event` row by SQL or a script): the next cron run finds the process,
  has no event left to run, ends it as done and resumes the publish operation. The waiting version is **published
  without review**.

In both cases the expworkflow instance stays in its waiting stage (`running`) with a process that no longer exists;
after step 3 nothing reads it any more. Nothing errors or is cancelled to a draft.

So: finish step 1 completely before step 2, and use the workflow admin for step 2. If a publication was left
waiting anyway, find its version among the pending versions of the object (`ezcontentobject_version.status = 5`)
and decide by hand what becomes of it: neither the kernel nor expworkflow will.

<!-- Copyright CJW Network and Exponential Foundation. All rights reserved. -->
