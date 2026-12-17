---
title: Planned changes with OpenSpec
audience: developer
category: standards
order: 95
summary: How a larger change to Exponential is planned before it is built - the OpenSpec directory, the plan-driven schema, the order proposal, specs, design, tasks, plan, apply and verify, and where finished changes and their specs go.
keywords: OpenSpec, specification, proposal, design, tasks, plan, verify, change, archive, plan-driven, schema, handoff, workflow designer, admin search
type: reference
---
# Planned changes with OpenSpec

This page is for developers who plan a larger change to Exponential, or build one somebody else planned. It explains
the `openspec/` directory at the root of the repository and how a change moves through it. Small fixes do not need
it; a change that adds a feature, a module or an extension, or that touches several designs, should start there.

OpenSpec ([github.com/Fission-AI/OpenSpec](https://github.com/Fission-AI/OpenSpec)) keeps the plan of a change as
plain Markdown next to the code, so the plan is reviewed in the same pull request as the code and stays in the
history. Nothing in `openspec/` is loaded by Exponential at run time.

## The directory

| Path | What it holds |
|---|---|
| `openspec/config.yaml` | The project context and the rules every artifact follows: architecture rules, the checks a change cites, the platform matrix of databases and search engines |
| `openspec/schemas/plan-driven/` | The schema: which artifacts a change has, in which order, and the template of each. `SOURCE` says where the shared schema is maintained |
| `openspec/changes/<name>/` | A change in progress: `proposal.md`, `specs/`, `design.md`, `tasks.md`, `plan.md`, `verify.md` |
| `openspec/changes/archive/<date>-<name>/` | A change that is finished and merged, kept as it was |
| `openspec/specs/` | The current behavior, one spec per capability; an archived change merges its specs here |
| `openspec/handoff/` | A longer specification of a ticket that changes refer to as their design source, with its mockups |

## The steps of a change

The schema `plan-driven` orders the artifacts as **proposal, specs, design, tasks, plan, apply, verify**:

1. **Proposal**: why the change is needed, what changes, which ticket it implements and what is out of scope.
2. **Specs**: the observable behavior as requirements with scenarios (*WHEN* ... *THEN* ...); no class names or
   file paths. Where behavior differs per siteaccess, role or search engine, a scenario says so.
3. **Design**: the extension that carries the change (and why any edit in `lib/` or `kernel/` is needed), the INI
   files and keys, the policies and limitations, the database tables and how an existing installation gets them.
4. **Tasks**: groups of work; each group lands its own tests and documentation.
5. **Plan**: the tasks as executable steps, test first.
6. **Apply**: the work, in a separate worktree, never in the main checkout.
7. **Verify**: the exact phpunit run line and result of each affected suite, and the other project checks.

When the change is merged it moves to `openspec/changes/archive/` and its specs update `openspec/specs/`.

## Planned and finished changes

| Change | State |
|---|---|
| `add-workflow-definitions`, `add-workflow-runtime`, `add-workflow-jobs-and-timers`, `add-workflow-admin-ui`, `add-workflow-review-options`, `add-workflow-integrations`, `add-workflow-webhooks-and-importers`, `add-workflow-reference-cases` | Planned: the graphical editorial workflows of the extension `expworkflow`; design source `openspec/handoff/expworkflow-16702-spec.md` |
| `fix-workflow-process-orphans` | Planned: a waiting workflow process whose event or workflow is gone is cancelled, never resumed (the kernel workflow processes) |
| `add-workflow-stage-edit-lock` | Planned: a stage of an editorial workflow says who may edit the content while it sits there (`anyone`, `author`, `assignees`, `nobody`), and a role limitation "Workflow stage" for `content/edit` and `content/publish` (expworkflow) |
| `archive/2026-12-03-add-graphql-event-feed-for-front-ends` | Finished: the GraphQL event feed for front ends: an event when the caches are cleared, webhook delivery through expqueue (with a live test against the job queue), the SDK names of the events (TypeScript SDK plan); specs in `openspec/specs/graphql/` |
| `archive/2026-12-03-add-api-key-siteaccess-limit` | Finished: personal API keys limited to siteaccesses (the key page, the console, the REST check, the GraphQL early answer), and public read keys a front end may ship (console; own rate limit) (TypeScript SDK plan); specs in `openspec/specs/api-keys/` |
| `archive/2026-12-03-add-graphql-mutations-sections-states-trash` | Finished: GraphQL mutations for the section, the object states and the trash, under the policies and workflows of the administration (TypeScript SDK plan); specs in `openspec/specs/graphql/` |
| `add-workflow-outward-action-safeguards`, `add-channel-posts`, `add-newsletter-welcome-series`, `add-form-destinations`, `add-ai-field-provenance`, `add-newsletter-segments`, `add-share-metadata` | Planned: marketing automation on top of the workflow designer (outward-action safeguards, posts to channels, newsletter welcome series, form destinations, AI field provenance, newsletter segments, share metadata); design source and build guide `openspec/handoff/marketing-automation-16741.md` |
| `add-mail-delivery-reports`, `add-mail-imap-processing`, `add-mail-starttls-stream-context`, `add-mail-xoauth2-configuration`, `add-newsletter-mailbox-settings` | Planned: the receiving side of mail (delivery reports, IMAP processing, STARTTLS stream context, XOAUTH2, the newsletter's mailbox settings); the shared reader rules landed first as `expMailReceive` |
| `add-dfs-s3-backend`, `add-valkey-cache-serverless`, `add-readonly-runtime`, `add-aws-lambda-deployment`, `add-multinode-shared-state` | Planned: Exponential on AWS Lambda and on several servers (Amazon S3 as file storage of the DFS cluster, all caches in Valkey, a read-only code directory with one writable root and logs on standard error, a reference deployment with AWS SAM and Bref and cronjobs as single runs with a shared lock); the Valkey part goes to `sevenx_valkey_cache`; shared state of several servers (rate limits, invalidation of local caches, jobs, uploads, event journal) in the database or Valkey, with a guard for new local state |
| `fix-newsletter-bounce-handling`, `remove-newsletter-legacy-bounce-parser` | In progress: five defects of the newsletter's bounce mailbox and one classification for returned mail; the password in the log and the bounce kind `delay` are fixed (cjw_newsletter 4.3.1, pull requests #375 and #376) |
| `adopt-admin4-tailwind-palette` | In progress: the admin4 colours from the Tailwind 3.4 palette and the logo orange are merged (pull request #369); two tasks are open |
| `add-api-access`, `add-api-account`, `add-api-account-profile`, `add-api-account-security`, `add-api-analytics-audit`, `add-api-bookmarks`, `add-api-bulk`, `add-api-bulk-transfer`, `add-api-cache`, `add-api-collaboration`, `add-api-content-locks`, `add-api-commerce`, `add-api-commerce-basket`, `add-api-community`, `add-api-content-classes`, `add-api-editorial`, `add-api-editorial-schedule`, `add-api-events`, `add-api-extension-takeover`, `add-api-ezjscore-bridge`, `add-api-feeds`, `add-api-field-privacy`, `add-api-forms`, `add-api-health`, `add-api-i18n`, `add-api-links`, `add-api-mailpreferences`, `add-api-media`, `add-api-media-focal`, `add-api-media-uploads`, `add-api-migrations`, `add-api-navigation`, `add-api-notification-preferences`, `add-api-notifications`, `add-api-notifications-stream`, `add-api-objects`, `add-api-objects-writes`, `add-api-operation-catalogue`, `add-api-pdf-export`, `add-api-roles`, `add-api-search`, `add-api-search-more`, `add-api-search-saved`, `add-api-seo`, `add-api-sites`, `add-api-tron-catalogue`, `add-api-url-aliases`, `add-api-users`, `add-api-view-resolve`, `add-api-webhook-endpoint-table`, `add-api-webhook-policies`, `add-api-webhooks`, `add-api-webhooks-rotation`, `add-api-webhooks-writes`, `add-api-workflows` | In review: the headless feature sets on the API contract (the operation catalogue, the ezjscore services bridge and the sets built on it), one pull request each, stacked; docs in `doc/eng-us/headless/` |
| `add-headless-contract` | In review: the headless contract of Redmine #16906 (defaults, retired fields, key scopes per class and section, contract CI, generated clients); docs in `doc/eng-us/headless/headless-contract.md` |
| `add-oauth-public-clients` | In review: OAuth for apps (gap G2 of the Exponential App): public clients, several redirect URIs with loopback ports, RFC 8414 metadata, refresh token reuse detection; docs in `doc/eng-us/headless/oauth-for-apps.md` |
| `archive/2026-11-02-add-admin-search` | Finished: search suggestions while typing and the search page with its filter bar; specs in `openspec/specs/admin/` |
| `archive/2026-11-30-add-graphql-package-event-kinds` | Finished: packages register event kinds of their own for GraphQL webhooks and subscriptions; specs in `openspec/specs/graphql/` |
| `archive/2026-12-04-add-newsletter-queue-delivery`, `archive/2026-12-04-add-newsletter-graphql`, `archive/2026-12-04-add-newsletter-ai-assist`, `archive/2026-12-04-add-newsletter-layout-editions` | Finished: cjw_newsletter connected to expqueue (queue delivery, at most once), the GraphQL API (sign-up with recorded consent), expai (copy check, subject proposals, review) and Exponential Layouts (layout editions); cjw_newsletter 5.0.0, 5.1.0 and 5.2.0, required through exponential-php-floor 1.1.16, 1.2.16 and 1.3.17; specs in `openspec/specs/newsletter/` and `openspec/specs/layouts/` |
| `archive/2026-12-03-add-graphql-content-classes` | Finished: the GraphQL API describes its content classes for code generators (`contentClasses`); specs in `openspec/specs/graphql/` |
| `archive/2026-12-03-add-graphql-cache-tags` | Finished: the answers of the GraphQL API name the purge tags of what they show (`X-Exponential-Cache-Tags`); specs in `openspec/specs/graphql/` |

This table is the one index of `openspec/changes/`. A change directory gets its row in the pull request that adds it.
The pull request that finishes a change moves the directory to `archive/<date>-<name>/`, merges its specs into
`openspec/specs/` and marks the row Finished; a finished change is not left among the planned ones. The German page
lists the same directories. `tests/tests/design/OpenspecIndexTest.php` fails when a directory has no row or a row
names a directory that does not exist.

`openspec/` in this repository holds the plans of changes to the kernel and to the extensions shipped in it. A
package with its own repository plans its own changes there; a change that spans the kernel and such a package is
planned here and names the package's pull requests as "Depends on".

## Related pages

- [Testing and continuous integration](testing-and-ci.md)
- [Source control and releases](source-control-and-releases.md)
- [Documentation and publishing](documentation-and-publishing.md)
- [Coding standards](coding-standards.md)
