# Usage

Define a workflow as JSON, store it, publish it, bind it to a class (see `doc/index.md`), then run it from the
command line or through the admin inbox. Every command takes `-s <siteaccess>` and prints the siteaccess it ran on;
long options use the `=` form. Files are `extension/expworkflow/bin/php/<command>.php`.

| Command | Options | Does |
|---|---|---|
| `install-schema` | `--install`, `--check`, `--print=<engine>`, `--write-files` | creates or upgrades the tables |
| `install-gate` | `--check`, `--operations=<list>` | puts the publish gate into the `content/publish/before` workflow, with `ReviewRelease` also into `content/hide/before`; with `--operations=delete,move,hide,removelocation` (any subset) puts the change gate into the `content/<operation>/before` workflows instead; `--operations=register` (also in the same list) puts the account gate into `user/register/before` and `user/activation/before` (needs `AvailableOperationList[]=user_activation`); `--check` also reports every operation that has a rule or a gate (installed once, missing, twice, not in `AvailableOperationList[]`); the INI line is not written, see INSTALL.md |
| `import-definition` | `--file=<path>`, `--publish` | stores a definition as a draft, optionally publishes it |
| `start` | `--object=<id>`, `--version=<n>`, `--user=<id>` | starts the bound workflow (permission as a web request) |
| `fire` | `--instance=<uuid>`, `--transition=<id>`, `--user=<id>`, `--note=<text>` | fires a person transition |
| `show` | `--object=<id>`, `--version=<n>` | prints the running instance and the last five ended ones (finished, cancelled), each with stage, status and history |
| `migrate` | `--identifier=<id>`, `--to=<n>`, `--dry-run`, `--user=<id>` | moves running instances to a newer definition version |
| `import` | `--from=<source>`, `--dry-run` | reads the settings of another workflow extension and stores draft definitions with disabled bindings |
| `cancel` | `<uuid>` (argument), `--comment=<text>` | cancels a running instance as the workflow system user: timers and the waited job are cancelled, the version becomes a draft again |

### Import

```
php extension/expworkflow/bin/php/import.php -s <sa> --from=ezapprove --dry-run
php extension/expworkflow/bin/php/import.php -s <sa> --from=ezapprove
```

`--from` is one of `--from=ezapprove`, `--from=ezwaituntildate` (both kernel), `--from=ezapprove2`, `--from=oweditorial`, `--from=xrowworkflow`, `--from=hideuntildate` (third party; read from their settings even when the extension is removed). The command prints the siteaccess and the source first. Exit 0: imported or nothing to import, 1: an error (also a missing or unknown `--from`, or a source whose importer is not available yet), 2: only unsupported settings were found. Run `--dry-run` first; see "Importers" in `doc/index.md`.

## Case 1 from the command line

```
php extension/expworkflow/bin/php/import-definition.php -s <sa> --file=case1.json --publish
php extension/expworkflow/bin/php/start.php -s <sa> --object=<id> --version=1 --user=<author>
php extension/expworkflow/bin/php/fire.php -s <sa> --instance=<uuid> --transition=approve --user=<reviewer>
php extension/expworkflow/bin/php/show.php -s <sa> --object=<id>
```

`start` and `fire` check the given user's permission, so an author cannot approve. `start` and `migrate` without `--user` act as the system user (`[Runtime] SystemUserID`). A reviewer's `fire` into
`published` does not publish at once: the version goes live when a cron part runs again, so the publish latency is the
cron interval. A version whose publish the gate deferred is finished by the kernel's `workflow.php` (the `frequent`
part: `php runcronjobs.php -s <sa> frequent`); a version that no kernel process waits for (a new object whose first
publish the gate sent back to draft, or a fire from the Workflow tab, the dashboard, `fire.php`, a timer or a job) is
published by the cron part `expworkflow` (`php runcronjobs.php -s <sa> expworkflow`) as the version's creator.

Pages the assistant (expai) prepares are published hidden; the publications into such a page pass the gate, and
showing the page (Reveal in the admin, or expai's Release) is what the workflow bound to the page reviews: the page
stays hidden until a reviewer accepts and the `frequent` cron part runs; a send-back drops the release, the page stays
hidden and can be changed and released again (`[PublishGate] PassHiddenPreparation`, `ReviewRelease`; `doc/index.md`,
"Pages in preparation").

The setting `[Actions] List[]` in `expworkflow.ini` lists the action names a definition may refer to (`notify`,
`hide`, `unhide`, `webhook`, `expai.draft`, `expai.translation.check`, `approval_mail`, `newsletter.send`).

## In the admin

Four pages work on the same definitions as the commands; `doc/index.md` ("Admin pages", "Editor") describes each.

- **List** (setup menu, Editorial workflows): one row per definition with its published version, bindings and running
  instances per stage. Edit a definition, duplicate it under a new identifier, archive it, or move running instances
  to the published version. **Duplicate** opens a small block under the button: type the identifier of the copy and
  confirm with the check-mark button; an empty identifier is refused. The row's actions wrap onto further lines when
  space is short.
- **Editor** (Edit in the list): stages are boxes, a transition is an output port drawn to the next
  stage, or connected with **Leads to** in its panel (no mouse needed). Stage boxes take the keyboard focus: Enter
  selects a stage, Delete asks before it removes the stage (a selected transition goes at once, as with **Delete
  selected**). Add stages and person, job, timer or object-state transitions from the palette, set names, colours, roles and groups in
  the side panel, and add bindings as chips. A new stage or transition takes its identifier from its name until you
  edit the identifier; saved identifiers stay. A click on the empty canvas or Escape returns to the workflow fields
  (name, start stage, state group). A timer fires at the date in an attribute of the content (with a fallback) or after
  a number of minutes, hours or days in the stage; a fixed calendar date is not supported. **Validate** shows the findings at the stage or transition that causes
  them; **Save as vN** stores a new draft version; **Publish** makes it the published version; **Discard** drops the
  unsaved changes. The three tool buttons wait for the server's answer before they take another click, and leaving the
  page, opening another version or deleting the open draft with unsaved changes asks first. A stage takes one of six
  named colour swatches (blue `#3b6ea5`, green `#6a8f3a`, amber `#b5791f`, red `#a53b3b`, purple `#7a4fa0`, grey
  `#888888`; the chosen one shows a check mark); a different colour stored in a definition is kept but shown with the dot of the stage kind. The editor
  follows light and dark mode, and below 1100 px the side panel sits under the canvas. Published versions never change, so a running
  instance keeps its version until it is moved. The header shows version, status, bindings and instances still running on
  an older version; the toolbar zooms, fits, undoes, redoes and deletes the selection; the findings list below the canvas selects what a
  finding concerns; the versions section opens older versions read-only and deletes other drafts nothing uses.
  **Undo** and **Redo** (buttons, or Ctrl/Cmd+Z, Ctrl/Cmd+Y and Ctrl/Cmd+Shift+Z outside text fields) step through the
  changes since the version was loaded. To move a transition to another stage, select it
  and drag the arrow head at its end onto the new stage. The overview (bottom right of the canvas, wide screens only)
  shows the whole graph and the visible part; drag it to pan. `+`, `-` and `0` on the focused canvas zoom in, out and fit.
  On a touch screen pinch zooms, one finger on the empty canvas pans, ports and the arrow head are larger, and a long
  press on a stage or transition opens a menu to remove it (a stage asks first).
  **Object-state transition:** choose "Object state" in the transition panel, then the state group and the state
  (radio groups). The stage's own group is not offered, and a notice says so when no other group exists. The
  transition row and the palette show a flag icon, the arrow gets its own colour. The instance moves on when the content gets that state; the Workflow tab says so under the stage.
  **State binding:** in the binding form choose **Starts: when the object gets a state** instead of the default **when
  published**, then the group and state; the rule chip reads "starts at state ...". Bindings save at once.
  **Condition transition:** choose "Condition" in the transition panel. The panel lists the tests as rows (at most 20;
  **Add test** is disabled at the limit, **Remove test** deletes a row). Per row choose the test (attribute is filled,
  image has alternative text, attribute has a related object, object has a related object) as a radio group, then the
  attribute, or for the last test the related class ("Any class" is the default). Only attributes of the classes bound
  to this workflow are offered, once each, and only those whose datatype fits the test (an image test lists image
  attributes only); a notice says so when no class is bound yet or no attribute fits. All rows must hold; for "or",
  draw two condition transitions with different tests to the same stage. The arrow shows a check-mark icon and its own
  colour. The Workflow tab names the tests an instance still misses. D:add-workflow-condition-transitions/7
  **External callback:** choose "External callback" in the transition panel, pick the webhook (the panel lists the
  webhooks that exist; without one it asks you to create a webhook first) and set how long to wait ("Expires after", an
  ISO 8601 duration, `P7D` by default). Roles and comment do not apply. The arrow has its own colour, also in the
  legend. D:add-workflow-inbound-callbacks/11
  **All translations finished:** choose it in the transition panel and tick the languages (the content languages of the
  site). Roles and comment do not apply. The arrow has its own colour, also in the legend; a stage may have only one such
  transition. D:add-workflow-translation-join/9
- **Tab** (content view, Workflow): the stage of each version of this content in a small read-only graph (current stage outlined, fitted to the box), pending timers, the
  waiting job, the history, and the transitions the user may fire, with a comment where required. A draft without a
  running workflow offers Start. **Cancel workflow** (needs `expworkflow/design`) ends a running instance after an
  in-page confirmation with an optional comment: its timers and waiting job are cancelled and a version that waited for
  publishing becomes a draft again. The tab lists running instances first, then drafts, then one folded group **Ended workflows (n)** holding the ended
  instances, each folded again (the last `[ContentTab] EndedInstanceLimit`, default 10). Where the author chooses the
  reviewers, a group of checkboxes lists the eligible users by name (up to `[ContentTab] ReviewerCandidateLimit`, default 50;
  beyond that the field for user ids remains). Publishing into review shows the notice "In review: <title>" on the next page. The message of an action is shown again after the page reloads; a
  failed action names the reason and offers **Reload**, and the buttons of an instance wait while its request runs.
  Details: `doc/index.md`, "Tab".
- **Overview** (setup menu, Publishing overview): definitions and binding warnings, kernel workflows and triggers
  with gate conflicts and double approval, and running work: instances per stage, overdue timers, long-waiting
  watchers (older than `[Overview] WatcherWarnAfter`), dead letters and drift.

**Editorial dashboard** (`expworkflow/dashboard`, setup menu): a board per published workflow with a column per
stage, laid out as a Kanban board (collapsible columns, sticky headers, sideways scrolling). Each card shows
`#<object id>`, class, assignees, author, time in stage, next timer, the votes `n/min` and the comment count, and has a
button per transition you may fire (not those that need a comment: use the Workflow tab). Dragging a card to another
column fires the transition only when exactly one you may fire leads there; otherwise the card stays and the board
says why (also while the card's request still runs). Filter by class, subtree, language,
**Assigned to me** and **Overdue**. You see only what you may read; a content that was never published is visible
to its creator and to the people who have it in their inbox. Needs the policy `expworkflow/dashboard`. Details:
`doc/index.md`, "Editorial dashboard".

**Choose reviewers** (Workflow tab of a draft): where a stage lets the author name the reviewers (`author_selects`),
choose them here before publishing, as user IDs separated by commas or spaces (anything else is refused with a
message). Publishing with too few reviewers sends the version back to draft with the note
`reviewers_missing`; choose the reviewers and publish again. Details: `doc/index.md`, "Author selects reviewers".

**Task page** (inbox): besides the transitions you may fire, an open task offers a comment field with "Add comment".
The comment goes into the workflow history without deciding anything; an empty comment is refused with a message. An
author who is also in the assignee group is counted under "waiting for me" in the inbox, like any approver.

**Publishing at a stage moved on by an automatic step (job, timer, object state or condition)** (for example an AI draft as the start stage): the version is
saved, the history says `awaits_automatic_step`, and it goes live when the workflow reaches its published stage.

## Holding deleting, moving and hiding

A binding rule has an operation: `publish` (the default; rules without a value keep publishing), `delete`, `move`,
`hide` or `removelocation`. A rule of one operation never applies to another, so a workflow bound to `delete` for the
class `article` holds every deletion of an article until its workflow reaches a stage of kind `published` (approved) or
`closed` (refused). Revealing hidden content is never held. An approved operation runs when the workflow cron part runs
(`php runcronjobs.php -s <sa> frequent`), one interval after the approval; if the situation changed meanwhile (the node is
gone, the content is hidden now, the new parent is gone), the request is cancelled with the history note
`no_longer_applies`. Without the kernel trigger for an operation (an administrator step), a rule of
that operation does nothing. In the editor the rule form has a "Gates" choice (publishing is preselected); the rule
summary names the operation when it is not publishing. Details and limits: `doc/index.md`, "Change gates".

## Limiting a role to workflow stages

In the role editor, the policies "Edit" and "Publish" of the module `content` offer the limitation "Workflow stage".
Pick one or more stages (`<workflow>/<stage>`, from the published workflows); the policy then applies only to content
whose running workflow instance sits in one of them. It can be combined with Class, Section and Subtree in the same
policy, and a stage can be picked from several workflows at once.

Content without a running instance is not matched by such a policy. Add a second policy without this limitation for
that content (for example limited by Class or Subtree). Unlike the "State" limitation of the kernel, the stage limitation
needs no role change when a workflow gets a new stage. Details: `doc/index.md`, "Workflow stage limitation".

## Holding account registrations

A rule with the operation `register` (in the editor: "Registering an account") holds new accounts of the bound group
until a workflow approves them. It needs the account gate: `install-gate --operations=register` (once, on request; see
INSTALL.md) and `AvailableOperationList[]=user_activation`. A registration into the bound subtree starts an instance
and the account stays disabled; the confirmation e-mail still has to be answered, but its link does not enable the
account while the request waits. A `published` stage enables the account (and finishes the registration) when the
workflow cron part runs (`php runcronjobs.php -s <sa> frequent`); a `closed` stage keeps it disabled, and a refused
account is never deleted automatically. Registrations outside the bound group, and sites without the gate, are not
affected. The inbox shows the request as "Account approval". Details: `doc/index.md`, "Registration approval".

## Notifications in the bell

On a site whose kernel has the notification list, you get an entry in the bell (and the list under it) when a task
waits for you, when an account registration waits for your approval, when a timer moved a request on from a stage you
look after, and when a change you asked for was refused (a held delete, move or hide). Opening the entry takes you to
the workflow dashboard and marks it read. You are not notified of what you did yourself. There is no extra mail: the collaboration
mail of a task still comes as before. Whether a notification also goes to chat, SMS or push is the administrator's
decision and off by default; the texts that leave the site name no person and no title. Details: `doc/index.md`,
"Notifications".

## Outward deliveries and test runs

An action that sends something out of the site (`webhook`, `approval_mail`, `newsletter.send`) is *outward*. Every outward delivery passes the
switch `[Outward] Delivery`, which is `disabled` by default: while it is off nothing leaves the site, and a skipped
delivery is recorded as a history entry (actions) or a delivery row (hooks), shown as "Not sent: outward delivery is
switched off." (or "suppressed" with its reason) in the reader's language. Publishes made by an import, a package
install, a restore, a content job or a script listed in `[Outward] BulkScripts[]` deliver nothing either; `doc/index.md` ("Outward deliveries") has the rules.

**Test** (editor, below the canvas): enter a node id, or search the content and pick a hit, and the editor walks the definition from the stage the content is in,
with a button per transition to choose the path. The result lists, per step, what would run: a mail-sending action
queues one job in test mode to you only, another outward action shows its preview, and actions that are not outward
are listed as "recorded, not executed". A test run changes no instance, history or ledger (a mail action queues its test job, each click again) and works while the switch is off. It needs the
policy `expworkflow/design`.

**Outward deliveries** (Publishing overview, setup menu): the state of the switch and every published definition with
its outward actions, at the stage or transition that holds them.

The policies and the `ezjscore/call` function list these pages need are in `INSTALL.md`.

## Sending a newsletter when content is approved

The action `newsletter.send` sends an edition of a newsletter list when a stage is entered or a transition fires. A
breaking-news article that reaches its published stage can send a copy of the template edition 40 of the list 12, with
the article added, to the segment 3, five minutes later:

```json
{
  "identifier": "breaking_news",
  "name": "Breaking news",
  "start": "draft",
  "stages": [
    { "id": "draft", "name": "Draft", "kind": "draft" },
    { "id": "review", "name": "Review", "kind": "waiting" },
    { "id": "live", "name": "Live", "kind": "published",
      "on_enter": [ { "action": "newsletter.send", "params": {
        "list": 12, "source": "template", "template": 40, "add_content": [ "yes" ], "segment": 3, "delay_minutes": 5 } } ] }
  ],
  "transitions": [
    { "id": "submit", "from": "draft", "to": "review", "by": "person", "submit": true },
    { "id": "approve", "from": "review", "to": "live", "by": "person" }
  ]
}
```

The list, the template and the segment must exist and belong together, or the editor shows a finding and the
definition cannot be published. The action is outward: nothing is sent while `[Outward] Delivery` is `disabled` or in an
import, and a test run mails only you. A list with approval keeps it: single-step approval puts a request into the
inbox and the send waits for it, workflow approval records the workflow and stage as the approval. Details:
`doc/index.md`, "newsletter.send".

## Deciding from the mail

A stage with the action `approval_mail` mails every approver one link per decision (for example "Approve" and "Send
back"). Opening a link shows a confirmation page: the content, the stage, the workflow, the decision and the person it
is taken for ("You decide as …"). Nothing happens until you press **Confirm**; add a comment there if the transition
asks for one. The decision counts as yours, with your rights at that moment, and the Workflow tab shows it as
"<name> (via mail link)" with your comment. A link works once: after one decision the other links of the same mail
say "You already decided from a link.", and a link that has expired or whose step was decided meanwhile says so; decide
in the Workflow tab of the content then. The link acts for the person it was sent to, also in a browser where someone
else is signed in, and leaves that sign-in untouched: do not forward the mail. Setup (key, `BaseURL`, delivery switch):
`doc/index.md`, "Approval from the mail".

## Waiting for an external system

A transition that fires by an **external callback** moves the content on when an outside system reports back (for
example a translation service). While the instance waits, the Workflow tab says "Waiting for the external system
"<hook>" (accepted until <time>)." for each such transition of the stage; the time is the stage entry plus the
transition's duration (default seven days). The history later shows "External system "<hook>"" as the one who fired,
with the note the system sent. The tab never shows the token. If a published workflow has a callback transition but
callbacks are switched off, have no token key or no base URL, the publishing overview warns about it, since nothing can
fire that transition then. Setup: `INSTALL.md` and `doc/index.md`, "Inbound callbacks".

Security: the right to edit webhooks (policy `expworkflow/hooks`) is in effect the right to fire callback transitions,
since a hook's receiver gets the offers and holds the secret that signs the answer. Give it only to those who may move
content past those stages. The cron part `expworkflow` must run with a siteaccess that shares the endpoint's VarDir, or
the failure counters of refused callbacks are not cleaned up there.

## Translation rounds

A stage with a **join** transition waits for the translations of the content: the transition lists the languages it
expects, and it fires by itself once each of them has a finished workflow. In the Workflow tab of the source the stage
shows "Translations:" with one line per language: finished, in progress in "<stage>", or not started. The tab of a
translation says "Part of the translation round of version <n> in "<stage>"." The history later shows "all translations
finished" as the one who fired. A cancelled translation workflow does not count; a new one for the same language takes
its place.

<!-- Copyright CJW Network and Exponential Foundation. All rights reserved. -->
