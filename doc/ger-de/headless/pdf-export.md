# Inhalte als PDF

**Worum es geht.** Der Funktionsbereich `export` ([Funktionsbereiche](funktionsbereiche.md)) erzeugt im Hintergrund ein
PDF eines Knotens, auf Wunsch mit seinen Kindern, und gibt es als kurzlebigen signierten Download aus. Gezeichnet wird
es vom PDF-Export des Kernels mit denselben Templates wie `content/pdf/<Knoten>` und Setup > PDF-Export
(`node/view/pdf.tpl`, `execute_pdf.tpl`, je Klasse, Knoten oder Sektion überschreibbar); das PDF-Design einer Site gilt
also unverändert. Job und Download sind die des Bereichs `bulk` ([Massenoperationen und Content-Jobs](massenoperationen-und-jobs.md)).

| Operation | REST | GraphQL | Was |
|---|---|---|---|
| `export.pdf` | `POST /api/content/v1/export/pdf` | `exportPdf` (Mutation) | `dryRun: true`: der Plan (Knoten, Beschreibung), nichts geschrieben; sonst wird der Job angelegt und sein Worker gestartet |
| `export.pdfJob` | `GET /api/content/v1/export/pdf/{id}` | `exportPdfJob` | der Job: `state`, `done`, `total`, `percent`, `error`, `bytes` wenn fertig |
| `export.pdfDownload` | `GET /api/content/v1/export/pdf/{id}/download` | `exportPdfDownload` | eine signierte Adresse des fertigen PDFs: `url`, `expires`, `name`, `bytes`, `sha256` |
| (die Datei) | `GET /api/content/v1/export/pdf/{id}/file?expires=&signature=` | - | das PDF, `application/pdf`, ohne Anmeldung, solange die Signatur gilt |

Die Eingabe von `export.pdf`: `nodeId` (Pflicht), `tree` (auch die Kinder, eine Ebene, wie ein Baum-Export),
`classes` (Klassen der Kinder; Standard alle), `title` (eine Titelseite mit diesem Titel; Standard keine), `dryRun`.

```bash
curl -s -X POST -H "Authorization: Bearer $KEY" -H 'Content-Type: application/json' \
     -d '{"nodeId":2,"tree":true,"title":"Start"}' https://www.example.com/api/content/v1/export/pdf
```

**Rechte.** Die Richtlinie `content/pdf`, für den Knoten mit ihren Limitierungen erneut geprüft (`canPdf()`, die Regel von
`content/pdf/<Knoten>`), und `content/read` des Knotens. Nur angemeldete Benutzer: ein Job gehört einem Benutzer. Der
Worker zeichnet das PDF als dieser Benutzer. Job und Download sind für den Besitzer oder `content/jobs`. Die
Download-Adresse funktioniert ohne Anmeldung `[BulkApiSettings] ExportLinkTTL` Sekunden (600), signiert mit dem Secret
`api_bulk_export_signing`: wie ein Passwort behandeln. Eine veränderte oder abgelaufene Adresse ergibt 403.

**Ereignisse.** Ist auch der Bereich `bulk` an, steht der Fortschritt in den Job-Ereignissen (`job.started`,
`job.finished`, `job.failed`, Typ `pdfexport`).

**Fehler.** 422 `refused`: kein solcher Knoten, nicht lesbar, kein `content/pdf`, eine unbekannte Klasse. 404: ein Job
eines anderen Benutzers oder Typs. 409 `not_ready`: Download eines Jobs, der nicht fertig ist.

**Standardmäßig aus.** Je Siteaccess einschalten:

```ini
[ApiOperationSettings]
EnabledSetList[]=export
```

Der Job-Typ ist `content.ini [ContentJobSettings] JobTypes[pdfexport]=expContentJobPdfExport`; die Datei liegt neben dem
Job und geht mit ihm, wenn fertige Jobs entfernt werden (`KeepDays`).

Tests: `tests/tests/kernel/classes/api/expApiExportOperationsTest.php` (ohne Datenbank).
