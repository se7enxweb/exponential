# expworkflow: the workflow designer

This page is for administrators who want editorial workflows (review, approval, translation checks, timed releases)
and for developers who build on them. `expworkflow` defines a workflow as data: stages, the transitions between them
and the actions that run on a transition. A definition is validated in one pass before it is saved, every finding
names the stage or transition it belongs to, and the definition is bound to content by class, section, subtree or
operation. It ships inside the kernel's repository, like `ezjscore` and `ezoe`, and is off until it is activated.
Added in 6.0.15 (2026-12-10). The full reference is the extension's own `extension/expworkflow/README.md`,
`INSTALL.md`, `USAGE.md` and `doc/index.md`.

## What it does

| Part | What |
|---|---|
| Definitions | One JSON object per workflow, validated before it is saved; drafts, published versions, duplicates, archive |
| Bindings | By class, section, subtree or operation, in that order of specificity |
| Gates | The publish gate (`content/publish/before`), optionally the change gate (delete, move, hide, remove location) and the account gate (registration, activation) |
| Actions | `notify`, `hide`, `unhide`, `webhook`, `approval_mail` as expqueue jobs; `expai.draft`, `expai.translation.check` and `newsletter.send` when those extensions are active |
| Timers, callbacks | Timed transitions, signed callbacks of external systems, signed approval links in mail; outward deliveries behind one switch, off by default |
| admin4 | The list of definitions and the editor (a canvas drawn with AntV X6), the publishing overview, the editorial dashboard, webhooks, and a **Workflow** tab in the content view |
| Command line | `install-schema`, `install-gate`, `start`, `fire`, `show`, `cancel`, `import`, `import-definition`, `migrate` in `extension/expworkflow/bin/php/` |

## Switch it on

1. `[ExtensionSettings] ActiveExtensions[]=expworkflow` in `settings/override/site.ini.append.php`. Actions, timers
   and job watching need `expqueue`; without it only the publish gate works.
2. Create the tables once per siteaccess: `php extension/expworkflow/bin/php/install-schema.php -s <siteaccess>`
   (MySQL and MariaDB, PostgreSQL, SQLite, Oracle, MongoDB; `--check` reports what is missing).
3. Put the publish gate in place: `php extension/expworkflow/bin/php/install-gate.php -s <siteaccess>`.
4. Give the policies `expworkflow/design` (the designer), `expworkflow/transition`, `expworkflow/start` and
   `expworkflow/cancel` (limited by workflow, transition, class, section and subtree), and `ezjscore/call` for the
   function list `expworkflow`.
5. `php bin/php/ezpgenerateautoloads.php -e` and clear the caches.

Nothing changes for an installation until these steps are done; no setting of the kernel and no existing table is
touched. Rolling back is described in the extension's `INSTALL.md`: cancel the held instances first, then remove the
gate events.

## Related pages

- [User notifications](../user-notifications.md): the notifications a workflow sends.
- [Extensions, themes and packages](README.md)
