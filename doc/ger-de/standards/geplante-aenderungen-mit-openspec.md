---
title: Geplante Änderungen mit OpenSpec
audience: developer
category: standards
order: 95
summary: Wie eine größere Änderung an Exponential geplant wird, bevor sie gebaut wird - das Verzeichnis OpenSpec, das Schema plan-driven, die Reihenfolge Vorschlag, Specs, Entwurf, Aufgaben, Plan, Umsetzung und Prüfung, und wohin fertige Änderungen und ihre Specs gehen.
keywords: OpenSpec, Spezifikation, Vorschlag, Entwurf, Aufgaben, Plan, Prüfung, Änderung, Archiv, plan-driven, Schema, Übergabe, Workflow-Designer, Suche in der Administration, specification, proposal, design, tasks, verify, change, archive, handoff
type: reference
---
# Geplante Änderungen mit OpenSpec

Diese Seite richtet sich an Entwickler, die eine größere Änderung an Exponential planen oder eine Änderung bauen, die
jemand anderes geplant hat. Sie erklärt das Verzeichnis `openspec/` im Wurzelverzeichnis des Repositorys und wie eine
Änderung es durchläuft. Kleine Korrekturen brauchen es nicht; eine Änderung, die eine Funktion, ein Modul oder eine
Erweiterung hinzufügt oder mehrere Designs berührt, sollte dort beginnen.

OpenSpec ([github.com/Fission-AI/OpenSpec](https://github.com/Fission-AI/OpenSpec)) hält den Plan einer Änderung als
einfaches Markdown neben dem Code, sodass der Plan im selben Pull Request wie der Code geprüft wird und in der
Historie bleibt. Exponential lädt zur Laufzeit nichts aus `openspec/`.

## Das Verzeichnis

| Pfad | Inhalt |
|---|---|
| `openspec/config.yaml` | Der Projektkontext und die Regeln, denen jedes Artefakt folgt: Architekturregeln, die Prüfungen, die eine Änderung nennt, die Plattformmatrix aus Datenbanken und Suchmaschinen |
| `openspec/schemas/plan-driven/` | Das Schema: welche Artefakte eine Änderung hat, in welcher Reihenfolge, und die Vorlage jedes Artefakts. `SOURCE` sagt, wo das gemeinsame Schema gepflegt wird |
| `openspec/changes/<name>/` | Eine laufende Änderung: `proposal.md`, `specs/`, `design.md`, `tasks.md`, `plan.md`, `verify.md` |
| `openspec/changes/archive/<datum>-<name>/` | Eine fertige und gemergte Änderung, so aufbewahrt, wie sie war |
| `openspec/specs/` | Das aktuelle Verhalten, eine Spec je Fähigkeit; eine archivierte Änderung führt ihre Specs hier zusammen |
| `openspec/handoff/` | Eine längere Spezifikation eines Tickets, auf die Änderungen als Entwurfsquelle verweisen, mit ihren Mockups |

## Die Schritte einer Änderung

Das Schema `plan-driven` ordnet die Artefakte als **Vorschlag, Specs, Entwurf, Aufgaben, Plan, Umsetzung, Prüfung**:

1. **Vorschlag** (`proposal.md`): warum die Änderung nötig ist, was sich ändert, welches Ticket sie umsetzt und was
   nicht dazugehört.
2. **Specs**: das beobachtbare Verhalten als Anforderungen mit Szenarien (*WHEN* ... *THEN* ...); keine Klassennamen
   oder Dateipfade. Wo sich das Verhalten je Siteaccess, Rolle oder Suchmaschine unterscheidet, sagt es ein Szenario.
3. **Entwurf** (`design.md`): die Erweiterung, die die Änderung trägt (und warum eine Änderung in `lib/` oder
   `kernel/` nötig ist), die INI-Dateien und Schlüssel, die Richtlinien und Einschränkungen, die Datenbanktabellen
   und wie eine bestehende Installation sie erhält.
4. **Aufgaben** (`tasks.md`): Gruppen von Arbeit; jede Gruppe bringt ihre eigenen Tests und ihre Dokumentation mit.
5. **Plan** (`plan.md`): die Aufgaben als ausführbare Schritte, Test zuerst.
6. **Umsetzung**: die Arbeit, in einem eigenen Worktree, nie im Haupt-Checkout.
7. **Prüfung** (`verify.md`): die genaue phpunit-Aufrufzeile und das Ergebnis jeder betroffenen Suite und die
   übrigen Projektprüfungen.

Ist die Änderung gemergt, wandert sie nach `openspec/changes/archive/`, und ihre Specs aktualisieren `openspec/specs/`.

## Geplante und fertige Änderungen

| Änderung | Stand |
|---|---|
| `add-workflow-definitions`, `add-workflow-runtime`, `add-workflow-jobs-and-timers`, `add-workflow-admin-ui`, `add-workflow-review-options`, `add-workflow-integrations`, `add-workflow-webhooks-and-importers`, `add-workflow-reference-cases` | Geplant: die grafischen redaktionellen Workflows der Erweiterung `expworkflow`; Entwurfsquelle `openspec/handoff/expworkflow-16702-spec.md` |
| `fix-workflow-process-orphans` | Geplant: ein wartender Workflow-Prozess, dessen Ereignis oder Workflow fehlt, wird abgebrochen und nie fortgesetzt (die Workflow-Prozesse des Kernels) |
| `add-workflow-stage-edit-lock` | Geplant: eine Stufe eines redaktionellen Workflows legt fest, wer den Inhalt in dieser Stufe bearbeiten darf (`anyone`, `author`, `assignees`, `nobody`), und eine Rollen-Einschränkung „Workflow-Stufe“ für `content/edit` und `content/publish` (expworkflow) |
| `archive/2026-12-03-add-graphql-event-feed-for-front-ends` | Fertig: der GraphQL-Ereignisstrom für Frontends: ein Ereignis, wenn die Caches geleert werden, Webhook-Zustellung über expqueue (mit einem Live-Test gegen die Job-Warteschlange), die SDK-Namen der Ereignisse (Plan des TypeScript-SDK); Specs in `openspec/specs/graphql/` |
| `archive/2026-12-03-add-api-key-siteaccess-limit` | Fertig: persönliche API-Schlüssel, die auf Siteaccesses begrenzt sind (die Schlüsselseite, die Konsole, die REST-Prüfung, die frühe Antwort von GraphQL), und öffentliche Leseschlüssel, die ein Frontend ausliefern darf (Konsole; eigene Ratenbegrenzung) (Plan des TypeScript-SDK); Specs in `openspec/specs/api-keys/` |
| `archive/2026-12-03-add-graphql-mutations-sections-states-trash` | Fertig: GraphQL-Mutationen für die Sektion, die Objektzustände und den Papierkorb, unter den Richtlinien und Workflows der Administration (Plan des TypeScript-SDK); Specs in `openspec/specs/graphql/` |
| `add-workflow-outward-action-safeguards`, `add-channel-posts`, `add-newsletter-welcome-series`, `add-form-destinations`, `add-ai-field-provenance`, `add-newsletter-segments`, `add-share-metadata` | Geplant: Marketing-Automatisierung auf dem Workflow-Designer (Schutz für Aktionen nach außen, Beiträge in Kanäle, Willkommensserie im Newsletter, Ziele für Formulare, Herkunft von KI-Feldern, Segmente im Newsletter, Metadaten zum Teilen); Entwurfsquelle und Bauanleitung `openspec/handoff/marketing-automation-16741.md` |
| `add-mail-delivery-reports`, `add-mail-imap-processing`, `add-mail-starttls-stream-context`, `add-mail-xoauth2-configuration`, `add-newsletter-mailbox-settings` | Geplant: die Empfangsseite von Mail (Zustellberichte, IMAP-Verarbeitung, STARTTLS-Stream-Kontext, XOAUTH2, die Postfach-Einstellungen des Newsletters); die gemeinsamen Regeln zum Lesen kamen zuerst als `expMailReceive` |
| `add-dfs-s3-backend`, `add-valkey-cache-serverless`, `add-readonly-runtime`, `add-aws-lambda-deployment`, `add-multinode-shared-state` | Geplant: Exponential auf AWS Lambda und auf mehreren Servern (Amazon S3 als Dateispeicher des DFS-Clusters, alle Caches in Valkey, ein schreibgeschütztes Code-Verzeichnis mit einer beschreibbaren Wurzel und Logs auf der Standardfehlerausgabe, eine Referenz-Bereitstellung mit AWS SAM und Bref und Cronjobs als einzelne Läufe mit gemeinsamer Sperre); der Valkey-Teil geht an `sevenx_valkey_cache`; gemeinsamer Zustand mehrerer Server (Limits, Invalidierung lokaler Caches, Jobs, Uploads, Event-Journal) in der Datenbank oder in Valkey, mit einem Wächter für neuen lokalen Zustand |
| `fix-newsletter-bounce-handling`, `remove-newsletter-legacy-bounce-parser` | In Arbeit: fünf Fehler des Bounce-Postfachs des Newsletters und eine Einordnung für zurückgekommene Mails; das Passwort im Log und die Bounce-Art `delay` sind behoben (cjw_newsletter 4.3.1, Pull Requests #375 und #376) |
| `adopt-admin4-tailwind-palette` | In Arbeit: die admin4-Farben aus der Tailwind-3.4-Palette und das Orange des Logos sind gemergt (Pull Request #369); zwei Aufgaben sind offen |
| `add-api-access`, `add-api-account`, `add-api-account-profile`, `add-api-account-security`, `add-api-analytics-audit`, `add-api-bookmarks`, `add-api-bulk`, `add-api-bulk-transfer`, `add-api-cache`, `add-api-collaboration`, `add-api-content-locks`, `add-api-commerce`, `add-api-commerce-basket`, `add-api-community`, `add-api-content-classes`, `add-api-editorial`, `add-api-editorial-schedule`, `add-api-events`, `add-api-extension-takeover`, `add-api-ezjscore-bridge`, `add-api-feeds`, `add-api-field-privacy`, `add-api-forms`, `add-api-health`, `add-api-i18n`, `add-api-links`, `add-api-mailpreferences`, `add-api-media`, `add-api-media-focal`, `add-api-media-uploads`, `add-api-migrations`, `add-api-navigation`, `add-api-notification-preferences`, `add-api-notifications`, `add-api-notifications-stream`, `add-api-objects`, `add-api-objects-writes`, `add-api-operation-catalogue`, `add-api-pdf-export`, `add-api-roles`, `add-api-search`, `add-api-search-more`, `add-api-search-saved`, `add-api-seo`, `add-api-sites`, `add-api-tron-catalogue`, `add-api-url-aliases`, `add-api-users`, `add-api-view-resolve`, `add-api-webhook-endpoint-table`, `add-api-webhook-policies`, `add-api-webhooks`, `add-api-webhooks-rotation`, `add-api-webhooks-writes`, `add-api-workflows` | In Prüfung: die Headless-Funktionsbereiche auf dem API-Vertrag (der Operationskatalog, die Brücke zu den ezjscore-Diensten und die Bereiche darauf), je ein Pull Request, gestapelt; Dokumentation in `doc/ger-de/headless/` |
| `add-headless-contract` | In Prüfung: der Headless-Vertrag von Redmine #16906 (Standards, ausgemusterte Felder, Schlüssel-Scopes pro Klasse und Sektion, Vertrags-CI, generierte Clients); Doku in `doc/ger-de/headless/headless-vertrag.md` |
| `add-oauth-public-clients` | In Prüfung: OAuth für Apps (Lücke G2 der Exponential App): öffentliche Clients, mehrere Redirect-URIs mit Loopback-Ports, RFC-8414-Metadaten, Erkennung wiederverwendeter Refresh-Token; Doku in `doc/ger-de/headless/oauth-fuer-apps.md` |
| `archive/2026-11-02-add-admin-search` | Fertig: Suchvorschläge beim Tippen und die Suchseite mit ihrer Filterleiste; Specs in `openspec/specs/admin/` |
| `archive/2026-11-30-add-graphql-package-event-kinds` | Fertig: Pakete registrieren eigene Ereignisarten für GraphQL-Webhooks und -Subscriptions; Specs in `openspec/specs/graphql/` |
| `archive/2026-12-04-add-newsletter-queue-delivery`, `archive/2026-12-04-add-newsletter-graphql`, `archive/2026-12-04-add-newsletter-ai-assist`, `archive/2026-12-04-add-newsletter-layout-editions` | Fertig: cjw_newsletter, verbunden mit expqueue (Versand über die Warteschlange, höchstens einmal), der GraphQL-API (Anmeldung mit aufgezeichneter Einwilligung), expai (Textprüfung, Betreffvorschläge, Prüfung durch die KI) und Exponential Layouts (Layout-Ausgaben); cjw_newsletter 5.0.0, 5.1.0 und 5.2.0, verlangt über exponential-php-floor 1.1.16, 1.2.16 und 1.3.17; Specs in `openspec/specs/newsletter/` und `openspec/specs/layouts/` |
| `archive/2026-12-03-add-graphql-content-classes` | Fertig: die GraphQL-API beschreibt ihre Inhaltsklassen für Codegeneratoren (`contentClasses`); Specs in `openspec/specs/graphql/` |
| `archive/2026-12-03-add-graphql-cache-tags` | Fertig: die Antworten der GraphQL-API nennen die Purge-Tags dessen, was sie zeigen (`X-Exponential-Cache-Tags`); Specs in `openspec/specs/graphql/` |

Die Artefakte von OpenSpec selbst sind auf Englisch geschrieben.

Diese Tabelle ist der eine Index von `openspec/changes/`. Ein Änderungsverzeichnis bekommt seine Zeile im Pull Request,
der es anlegt. Der Pull Request, der eine Änderung fertigstellt, verschiebt das Verzeichnis nach
`archive/<datum>-<name>/`, führt ihre Specs in `openspec/specs/` zusammen und setzt die Zeile auf Fertig; eine fertige
Änderung bleibt nicht unter den geplanten. Die englische Seite listet dieselben Verzeichnisse.
`tests/tests/design/OpenspecIndexTest.php` schlägt fehl, wenn ein Verzeichnis keine Zeile hat oder eine Zeile ein
Verzeichnis nennt, das es nicht gibt.

`openspec/` in diesem Repository enthält die Pläne von Änderungen am Kernel und an den Erweiterungen, die er
mitbringt. Ein Paket mit eigenem Repository plant seine Änderungen dort; eine Änderung, die Kernel und ein solches
Paket umfasst, wird hier geplant und nennt die Pull Requests des Pakets als „Depends on“.

## Verwandte Seiten

- [Tests und Continuous Integration](tests-und-ci.md)
- [Versionsverwaltung und Releases](versionsverwaltung-und-releases.md)
- [Dokumentation und Veröffentlichung](dokumentation-und-veroeffentlichung.md)
- [Programmierstandards](programmierstandards.md)
