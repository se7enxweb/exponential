# Versionen und redaktionelle Arbeit

**Worum es geht.** Der Funktionsbereich `editorial` ([Funktionsbereiche](funktionsbereiche.md)) gibt redaktionellen
Frontends und Agenten die Versionen eines Objekts, Entwürfe, den feldweisen Unterschied zweier Versionen, den
Veröffentlichungsplan, den Kollaborations-Eingang und die Entscheidungen von Freigaben, nach den Regeln des Kernels.

| Operation | REST | GraphQL | Was |
|---|---|---|---|
| `editorial.versions` | `GET /api/content/v1/editorial/objects/{objectId}/versions?status=&limit=&offset=` | `editorialVersions` | die lesbaren Versionen, neueste zuerst: `version`, `status`, `creatorId`, `mine`, `created`, `modified`, `initialLanguage`, `languages` |
| `editorial.version` | `GET .../objects/{objectId}/versions/{version}` | `editorialVersion` | eine Version |
| `editorial.diff` | `GET .../objects/{objectId}/diff?from=&to=&language=` | `editorialDiff` | je Feld: `identifier`, `datatype`, `from`, `to` (Textform des Datentyps), `changed`; `to` ist standardmäßig die aktuelle Version |
| `editorial.drafts.create` | `POST .../objects/{objectId}/drafts` | `editorialDraftsCreate` | ein neuer Entwurf aus der aktuellen Version oder `fromVersion`, in `language` |
| `editorial.drafts.discard` | `POST .../objects/{objectId}/versions/{version}/discard` | `editorialDraftsDiscard` | entfernt einen Entwurf (409 `not_a_draft` für jede andere Version) |
| `editorial.drafts.form` | `GET .../objects/{objectId}/versions/{version}/form` | `editorialDraftsForm` | was das Bearbeitungsformular eines eigenen Entwurfs zeigt (content/edit/edit.tpl): Objekt- und Klassenname, Sprache und ihr Name, jedes Feld mit Datentyp, Kategorie, Pflicht und gespeichertem Wert (nie ein Passwort; ein Feld, das graphql.ini verbirgt, kommt ohne Wert und mit `hidden`), die Einstellungen des Klassenattributs (`settings`), was ein Datentyp mit `expApiFormFieldState` für sein Bearbeitungstemplate liefert (`state`; ezimage: das Bild, sein Bearbeitungs-Alias und die Auswahl eines vorhandenen Bildes), content.ini `AdditionalTemplates`, das Formular-Token der Session und `redirectAfter`. Nur lesend: das Formular sendet an content/edit, die Attributkategorien (`categories`: Standard und Namen), und `page`: die in content.ini `AdditionalTemplates` genannten Templates für den Entwurf gerendert (`blocks`: Template und HTML), die Design-Stylesheets und -Skripte, die sie anfordern (`stylesheetFiles`, `scriptFiles`), und deren gepackte Adressen (`stylesheets`, `scripts`); mit Bearbeitungssperren nimmt oder verlängert es die Sperre wie das Öffnen der Seite, und `locked` sagt, dass ein anderer Benutzer sie hält (die Seite zeigt dann die Sperre, nicht das Formular) |
| `editorial.schedule` | `GET .../objects/{objectId}/schedule` | `editorialSchedule` | Veröffentlichen am (Datum des neuesten Entwurfs für das Warte-Ereignis) und Abschalten am (Datum der veröffentlichten Version für den Hide-Cronjob) |
| `editorial.inbox` | `GET /api/content/v1/editorial/inbox?status=&role=&type=&limit=&offset=` | `editorialInbox` | die Kollaborations-Einträge des Anfragenden, mit `waiting`, `waitingForMe`, `unreadItems` |
| `editorial.approval.approve` | `POST .../approvals/{itemId}/approve` | `editorialApprovalApprove` | gibt eine wartende Freigabe frei (optional `comment`); der Freigabe-Workflow veröffentlicht dann |
| `editorial.approval.reject` | `POST .../approvals/{itemId}/reject` | `editorialApprovalReject` | lehnt sie ab |
| `editorial.approval.comment` | `POST .../approvals/{itemId}/comments` | `editorialApprovalComment` | ergänzt einen Kommentar (`text`), solange der Eintrag offen ist oder wartet, wie die Freigabeseite (409 `closed` nach der Entscheidung); mehr aus dem Kollaborationsmodul: [Kollaboration](kollaboration.md) |
| `editorial.schedule.set` | `POST .../objects/{objectId}/versions/{version}/schedule` | `editorialScheduleSet` | schreibt `publishAt` (ISO 8601; fehlt oder null: jetzt) und `takeDownAt` (fehlt: bleibt; null: gelöscht) in einen eigenen Entwurf; mit `publish: true` wird er über content/publish veröffentlicht, wo ein „Warten bis Datum“-Ereignis ihn bis zum Datum hält (`status` pending, `deferred` true) |
| `editorial.drafts.publish` | `POST .../objects/{objectId}/versions/{version}/publish` | `editorialDraftsPublish` | veröffentlicht einen eigenen Entwurf über content/publish: `status` published, pending (ein Workflow wartet: Freigabe, Datum) oder cancelled |
| `editorial.editing` | `GET .../objects/{objectId}/editing` | `editorialEditing` | wer bearbeitet: die in den letzten 60 Minuten geänderten Entwürfe mit `version`, `language`, `creatorId`, `mine`, `modified` |
| `editorial.lock.get` | `GET .../objects/{objectId}/lock?language=` | `editorialLockGet` | die Bearbeitungssperre des Objekts in `language` (Standard: seine Hauptsprache): `held`, wer sie hält (`userId`, `userName`), `acquired`, `expires`, `mine`; nur aufgeführt, wenn [Bearbeitungssperren](../funktionen/6.0/bearbeitungssperren.md) eingeschaltet sind |
| `editorial.lock.acquire` | `POST .../objects/{objectId}/lock` | `editorialLockAcquire` | nimmt die Sperre oder verlängert die eigene; 409 `locked` (mit dem Halter in `lock`), solange ein anderer Benutzer sie hält, 403 ohne `content/edit` in der Sprache |
| `editorial.lock.release` | `POST .../objects/{objectId}/lock/release` | `editorialLockRelease` | gibt die eigene Sperre zurück |
| `editorial.lock.forceRelease` | `POST .../objects/{objectId}/lock/force-release` | `editorialLockForceRelease` | bricht die Sperre eines anderen Benutzers: braucht `content/unlock` (sonst 403), wird protokolliert (`content.object.lock.break`), und der Halter erfährt es beim nächsten Speichern |

**Rechte.** Versionen: `content/versionread` und die Prüfung jeder Version (`canVersionRead()`). Unterschied:
`content/diff`. Entwürfe: `content/edit`; Verwerfen braucht `canVersionRemove()`. Plan: `content/edit`. Eingang,
Freigaben und Kommentare: angemeldete Benutzer für ihre eigenen Einträge; entscheiden darf nur ein Freigeber einer
wartenden Freigabe (per Rolle oder Gruppe, `inboxIsApprover`). Was der Anfragende nicht sehen darf, ergibt 404 wie
etwas Unbekanntes. Benutzer- und Passwortfelder erscheinen nie in einem Unterschied.

**Fehler.** 404 nicht gefunden oder nicht sichtbar; 403 Recht fehlt; 409 `not_a_draft`, `not_an_approval`,
`decided`, `closed`, `no_publish_date`, `no_take_down_date`, `take_down_before_publish`; 422 `invalid`.

**Planen.** Die Daten landen dort, wo der Kernel sie liest (`expContentSchedule`): das Veröffentlichungsdatum im
Datumsfeld der Klasse, das ein „Warten bis Datum“-Ereignis des Workflows an content/publish nennt, das Ablaufdatum im
Feld aus `content.ini [HideSettings] HideDateAttributeList[<Klasse>]`. Nur der Autor des Entwurfs, der das Objekt
bearbeiten darf, plant oder veröffentlicht ihn.

**Ereignisse.** Der Bereich bringt sechs Arten ins Ereignisjournal, notiert, wo immer es geschieht (Administration, API,
Workflow), solange der Bereich angeboten wird, jeweils an das Objekt und `content/versionread` gebunden:
`version.created` (`version`, `language`, `creatorId`, `fromVersion`), `version.scheduled` (`version`, `publishAt`,
`takeDownAt`, `deferred`, `status`), `approval.requested` (`itemId`, `version`, `authorId`), `approval.decided`
(`itemId`, `version`, `decision`: approved oder denied, `deciderId`), `content.lock.acquired` (`language`, `userId`: der
Halter, `expires`), `content.lock.released` (`language`, `userId`, `forced`: von einem Administrator gebrochen). Webhooks, GraphQL-Subscriptions und `events.feed`
bieten sie an. Eine Freigabe von „Benutzerkonten freigeben“ über die API setzt ihren Workflow sofort fort, wie die
Freigabeseite.

**Standardmäßig aus.** Je Siteaccess einschalten:

```ini
[ApiOperationSettings]
EnabledSetList[]=editorial
```

Tests: `tests/tests/kernel/classes/api/expApiEditorialOperationsTest.php` (ohne Datenbank).
