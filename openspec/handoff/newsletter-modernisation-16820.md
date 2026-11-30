# Handoff: modernising cjw_newsletter — five planned changes

Redmine #16820 (https://pm.team.in-mv.com/issues/16820), subtickets #16821 to #16825. Follows #16741
(`openspec/handoff/marketing-automation-16741.md`), whose principles apply here as well.

This page is the guide for the developer who builds the five changes below. Each change has its proposal, specs,
design, tasks and plan under `openspec/changes/<name>/`; this page says how they fit together, in which order to
build them, what has already been decided, and how to carry a change from plan to release.

---

## 1. What this is about

cjw_newsletter is the newsletter system of Exponential and stays the only one: lists, double opt-in, recurring sends
with the "new articles" condition, article pools, approval of editions, A/B subject tests, open and click statistics,
throttling per transport, batches and back-off on temporary failures are all taken as given. These changes connect it
to the newer building blocks — expqueue, the GraphQL API, expai and Exponential Layouts — instead of building
anything next to it. One kernel change lets packages report their own events to GraphQL webhooks and subscriptions.

## 2. The changes, in the order to build them

| # | Change | Ticket | Carried by | Lands in | Schema |
|---|---|---|---|---|---|
| 1 | `add-newsletter-queue-delivery` | #16821 | cjw_newsletter | package `se7enxweb/cjw_newsletter` | none |
| 2 | `add-newsletter-graphql` | #16822 | cjw_newsletter | package `se7enxweb/cjw_newsletter` | release 5.0.0 |
| 3 | `add-newsletter-ai-assist` | #16823 | cjw_newsletter (calls expai) | package `se7enxweb/cjw_newsletter` | release 5.1.0 |
| 4 | `add-newsletter-layout-editions` | #16824 | explayouts, explayouts_ui_api, cjw_newsletter | the three packages | release 5.2.0 |
| 5 | `add-graphql-package-event-kinds` | #16825 | kernel | this repository | none |

1 and 2 are small and independent of each other and of #16702. 3 builds on expai as it is and on the "AI — check"
marking of `add-ai-field-provenance` (#16741). 4 is the largest and comes last; it is split into milestones M1–M4,
and M1 (the mail group in explayouts and explayouts_ui_api) can be released on its own. 5 is independent; 2 works
without it (section 4).

**Schema upgrade files.** cjw_newsletter's upgrade files live under
`update/database/{mysql,postgresql,sqlite}/<x.y>/dbupdate-<from>-to-<to>.sql`. The releases above are the plan:
`4.3.4 → 5.0.0` (2), `5.0.0 → 5.1.0` (3), `5.1.0 → 5.2.0` (4). If the previous release is not out yet when a change
lands, its statements go into that still unreleased upgrade file instead, so no empty releases appear.

## 3. How to carry a change from plan to release

The schema `plan-driven` and `openspec/config.yaml` define the order and the rules; the general description is
`doc/eng-us/standards/planned-changes-with-openspec.md`. For each change, in the order of section 2:

1. **Read and challenge** the proposal, the specs and the design. If something is wrong or not wanted, change the
   artifact first and run `openspec validate <change> --strict`; do not carry a disagreement into the code.
2. **Check the tasks and the plan** against the code as it is now. They were written on 30.11.2026 against
   cjw_newsletter 4.3.x, explayouts 1.4.x and the kernel of that day; line numbers and file names may have moved.
   The plan is test first: every step that changes behavior starts with a failing test.
3. **Apply** in a separate worktree (e.g. `../exponential-<change-name>`), never in the main checkout. For changes
   that land in a package, the code goes to that package's repository; the plan stays here. Code comments are
   short and self-contained, without decision ids (`D3`, …): the package repositories have no `openspec/`.
4. **Write `verify.md`**: the exact phpunit run lines and results of each affected suite, and the other checks of
   `openspec/config.yaml`.
5. **Pull requests**: one per repository. For change 4 in the order explayouts → explayouts_ui_api →
   cjw_newsletter, each milestone as it is done. Raise the `composer.json` constraints here once a release exists.
6. **Archive** once the release that carries the change is required by `composer.json` (for 5: once merged):
   `openspec archive <change>`. Its specs then move to `openspec/specs/`. Update the table "Planned and finished
   changes" in `doc/eng-us/standards/planned-changes-with-openspec.md` (and its German counterpart).

With the OpenSpec command line tool, `openspec status --change <name>` shows which artifact is next and
`openspec instructions <artifact> --change <name>` prints the template and its rules.

## 4. What is decided

These decisions were taken by the owner of the plans; the designs record them with their reasons.

- **At most once (1, D7).** A send item whose outcome is unknown (a worker died after the claim) is never sent again
  automatically; an administrator chooses "send again" or "close". A possibly lost mail is preferred over a possible
  duplicate.
- **Off by default (1).** `QueueDelivery=disabled`; without expqueue, or switched off, the cronjobs work as today.
  With queue delivery on, the cron part keeps every open send supplied with its job and sends nothing itself.
- **Package release 5.0.0 and minimum kernel (2).** The GraphQL part needs Exponential 6.0.15 or later (7.0.0
  included) for mutation extensions. The README says so; there is no check in code.
- **Web form in the same change (2).** The sign-up form moves to the new sign-up service in change 2: inputs are
  checked before the address is looked up, the answer is the same whether an address is known or not, and the
  consent wording shown and its version are recorded — today the form logs a fixed system text and reveals known
  addresses.
- **Events through `mutation` until 5 exists (2, D9).** Confirmed and unsubscribed are reported as the kernel's
  `mutation` event with the names `newsletterSubscriptionConfirmed` and `newsletterUnsubscribed`. Once change 5 is
  in the kernel, the package registers `newsletter.subscription.confirmed` / `newsletter.unsubscribed`; the mutation
  names stay.
- **AI parts enabled by default (3).** `[AiAssistSettings] Enabled=enabled`; nothing appears until expai is active
  and its own switch is on. Only edition content with unresolved placeholders is sent to the AI service.
- **Shared block text (4).** Layout blocks have no language; content blocks follow the send language, own block
  text is the same in every language and the mail check warns about it. Layouts per language would be a change of
  their own.
- **Package pull requests per milestone (4)**, without waiting for a separate approval of M1.
- **Event kinds (5).** An end point that names no events keeps getting core kinds only; package kinds must be named
  (or a namespace like `newsletter.*`). Events without an object are visible only with an unlimited policy (no
  package-supplied check). Declared fields: at most 20 per kind, `data` at most 8 KB per event.

## 5. Out of scope for all five

- A second newsletter or campaign system, or an external mail service inside the CMS.
- Recurring sends planned ahead as jobs (they are still created by the cron part; a later change).
- SMS through expqueue.
- Layouts per language.
