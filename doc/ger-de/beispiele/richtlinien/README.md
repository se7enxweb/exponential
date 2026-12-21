---
title: Richtlinienfunktionen und Einschränkungen
audience: developer, admin
category: examples
order: 0
summary: Die Richtlinienfunktionen und Einschränkungen jedes Moduls, mit den Ansichten, die sie prüfen.
keywords: Beispiele, Referenz, Richtlinienfunktionen und Einschränkungen, examples, reference
type: generated
generated: exp:help:examples
---
# Richtlinienfunktionen und Einschränkungen

Die Richtlinienfunktionen jedes Moduls und die Einschränkungen, die jede tragen kann, aus `$FunctionList` in seiner `module.php`, mit den Ansichten, die sie prüfen, und Beispielen in PHP und Templates.

| Modul | Richtlinienfunktionen |
|---|---|
| [analytics](analytics.md) | `read` |
| [apikey](apikey.md) | `create` |
| [audit](audit.md) | `manage`, `read` |
| [class](class.md) | (keine: `class/*`) |
| [collaboration](collaboration.md) | (keine: `collaboration/*`) |
| [content](content.md) | `bookmark`, `cleantrash`, `create`, `dashboard`, `diff`, `edit`, `hide`, `jobs`, `manage_locations`, `move`, `pdf`, `pendinglist`, `publish`, `publish_without_notification`, `read`, `remove`, `restore`, `reverserelatedlist`, `tipafriend`, `translate`, `translations`, `unlock`, `urltranslator`, `urltranslator_import`, `versionread`, `versionremove`, `view_embed`, `view_system_url` |
| [contentcheck](contentcheck.md) | `brokenrelations`, `fixfiles`, `permissions`, `quarantine`, `storage`, `trash`, `unreferenced` |
| [contentfinder](contentfinder.md) | `delete`, `search` |
| [csp](csp.md) | (keine: `csp/*`) |
| [datatable](datatable.md) | `connections`, `manage`, `read`, `sync` |
| [directupload](directupload.md) | `presign` |
| [encryption](encryption.md) | `audit`, `decrypt`, `manage`, `userkeys` |
| [error](error.md) | (keine: `error/*`) |
| [exphelp](exphelp.md) | `context`, `feedback`, `read` |
| [expimageeditor](expimageeditor.md) | `edit` |
| [expworkflow](expworkflow.md) | `cancel`, `dashboard`, `design`, `hooks`, `start`, `transition` |
| [ezinfo](ezinfo.md) | `read` |
| [ezjscore](ezjscore.md) | `call`, `run` |
| [ezoe](ezoe.md) | `browse`, `disable_editor`, `editor`, `relations`, `search` |
| [graphql](graphql.md) | `administrate`, `playground`, `query` |
| [infocollector](infocollector.md) | `read` |
| [layout](layout.md) | (keine: `layout/*`) |
| [mailpreferences](mailpreferences.md) | `administrate`, `export` |
| [migration](migration.md) | `deploy`, `edit`, `read`, `remotes`, `rollback`, `run` |
| [moderation](moderation.md) | `act`, `personaldata`, `read` |
| [notification](notification.md) | `administrate`, `use` |
| [oauth](oauth.md) | `authorize` |
| [oauthadmin](oauthadmin.md) | (keine: `oauthadmin/*`) |
| [package](package.md) | `create`, `edit`, `export`, `export_extension`, `import`, `install`, `list`, `read`, `remove` |
| [pdf](pdf.md) | `create`, `edit` |
| [role](role.md) | (keine: `role/*`) |
| [rss](rss.md) | `edit`, `feed` |
| [search](search.md) | `stats` |
| [secrets](secrets.md) | `manage` |
| [section](section.md) | `assign`, `edit`, `view` |
| [settings](settings.md) | (keine: `settings/*`) |
| [setup](setup.md) | `administrate`, `aliases`, `install`, `logs`, `managealiases`, `managecache`, `managecronjobs`, `managelogs`, `preload`, `setup`, `system_info`, `unmasklogs` |
| [shop](shop.md) | `administrate`, `buy`, `edit_status`, `myorders`, `setstatus`, `setup` |
| [state](state.md) | `administrate`, `assign` |
| [staticpublish](staticpublish.md) | `build`, `publish`, `read`, `setup` |
| [switchlanguage](switchlanguage.md) | (keine: `switchlanguage/*`) |
| [trigger](trigger.md) | (keine: `trigger/*`) |
| [uiswitch](uiswitch.md) | `design`, `language` |
| [url](url.md) | (keine: `url/*`) |
| [user](user.md) | `activation`, `audit`, `deactivate`, `hygiene`, `login`, `passkeys_manage`, `password`, `preferences`, `register`, `selfedit`, `sessions`, `sessions_manage` |
| [usernotification](usernotification.md) | `use` |
| [visual](visual.md) | (keine: `visual/*`) |
| [webhook](webhook.md) | `manage`, `read` |
| [workflow](workflow.md) | (keine: `workflow/*`) |

- [Alle Beispiele](../README.md)

---

Erzeugt von `./console exp:help:examples --language=ger-de` aus `kernel/classes/ezrole.php`. Bearbeiten Sie diese Seite nicht: Ändern Sie die Quelle oder die deutsche Übersetzung und erzeugen Sie sie neu ([wie](../README.md#so-entstehen-die-generierten-seiten)). Freie Dokumentation: [GFDL 1.3 oder später](../../hilfe/freie-dokumentation.md).
