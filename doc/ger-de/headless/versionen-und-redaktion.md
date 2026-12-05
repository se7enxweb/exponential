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
| `editorial.schedule` | `GET .../objects/{objectId}/schedule` | `editorialSchedule` | Veröffentlichen am (Datum des neuesten Entwurfs für das Warte-Ereignis) und Abschalten am (Datum der veröffentlichten Version für den Hide-Cronjob) |
| `editorial.inbox` | `GET /api/content/v1/editorial/inbox?status=&role=&type=&limit=&offset=` | `editorialInbox` | die Kollaborations-Einträge des Anfragenden, mit `waiting`, `waitingForMe`, `unreadItems` |
| `editorial.approval.approve` | `POST .../approvals/{itemId}/approve` | `editorialApprovalApprove` | gibt eine wartende Freigabe frei (optional `comment`); der Freigabe-Workflow veröffentlicht dann |
| `editorial.approval.reject` | `POST .../approvals/{itemId}/reject` | `editorialApprovalReject` | lehnt sie ab |
| `editorial.approval.comment` | `POST .../approvals/{itemId}/comments` | `editorialApprovalComment` | ergänzt einen Kommentar (`text`) |

**Rechte.** Versionen: `content/versionread` und die Prüfung jeder Version (`canVersionRead()`). Unterschied:
`content/diff`. Entwürfe: `content/edit`; Verwerfen braucht `canVersionRemove()`. Plan: `content/edit`. Eingang,
Freigaben und Kommentare: angemeldete Benutzer für ihre eigenen Einträge; entscheiden darf nur ein Freigeber einer
wartenden Freigabe (per Rolle oder Gruppe, `inboxIsApprover`). Was der Anfragende nicht sehen darf, ergibt 404 wie
etwas Unbekanntes. Benutzer- und Passwortfelder erscheinen nie in einem Unterschied.

**Fehler.** 404 nicht gefunden oder nicht sichtbar; 403 Recht fehlt; 409 `not_a_draft`, `not_an_approval`,
`decided`; 422 `invalid`.

**Standardmäßig aus.** Je Siteaccess einschalten:

```ini
[ApiOperationSettings]
EnabledSetList[]=editorial
```

Tests: `tests/tests/kernel/classes/api/expApiEditorialOperationsTest.php` (ohne Datenbank).
