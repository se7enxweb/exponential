# Massenoperationen und Content-Jobs

**Was das ist.** Der Funktionsbereich `bulk` ([Funktionsbereiche](funktionsbereiche.md)) bringt die Content-Jobs des
Kernels in den Vertrag: die großen Teilbaum-Operationen, die im Hintergrund in Stapeln laufen, mit Sperren, einem
Zwischenstand pro Stapel, Abbrechen und Fortsetzen (`kernel/classes/contentjob/`, die Job-Seiten unter
`content/jobs`). Ein Frontend oder ein Agent plant eine Operation, ohne etwas zu schreiben, startet sie, verfolgt den
Fortschritt und bricht sie ab. Die Jobs der Job-Warteschlange (expqueue) sind der Bereich `jobs` dieser Erweiterung.

| Operation | REST | GraphQL | Was |
|---|---|---|---|
| `bulk.contentJobTypes` | `GET /api/content/v1/bulk/content-job-types` | `bulkContentJobTypes` | die Typen, die die API starten darf, mit ihren Parametern |
| `bulk.contentJobs.list` | `GET /api/content/v1/bulk/content-jobs[?state=&all=&limit=&offset=]` | `bulkContentJobsList` | Jobs, neueste zuerst: die eigenen, alle mit `all=true` und `content/jobs` |
| `bulk.contentJobs.get` | `GET /api/content/v1/bulk/content-jobs/{id}` | `bulkContentJobsGet` | ein Job: Zustand, Fortschritt, Ergebnis, Fehler |
| `bulk.contentJobs.start` | `POST /api/content/v1/bulk/content-jobs` | `bulkContentJobsStart` | `{type, params, dryRun}`: mit `dryRun: true` nur der Plan (Knoten, Sperren, der Job, der eine davon hält), nichts wird geschrieben; sonst wird der Job angelegt und sein Worker gestartet |
| `bulk.contentJobs.cancel` | `POST /api/content/v1/bulk/content-jobs/{id}/cancel` | `bulkContentJobsCancel` | ein wartender oder fehlgeschlagener Job sofort, ein laufender nach seinem aktuellen Stapel |

Angeboten werden die Typen aus `rest.ini [BulkApiSettings] ContentJobTypeList[]`, die registriert sind
(`content.ini [ContentJobSettings] JobTypes[]`): standardmäßig `remove`, `copy`, `move`, `hide`, `reveal`, `section`,
`state`, `addlocation`, `removelocation`. Paketinstallationen, Audit-Exporte, Handbücher, Übertragungen und Moderation
bleiben in der Administration.

**Wer.** Nur angemeldete Benutzer, nie eine öffentliche Anfrage. Beim Start gelten die Regeln des Typs für den
anfragenden Benutzer, wie in der Administration (`content/remove`, `content/move` mit der unter dem neuen Elternknoten
erlaubten Klasse, `content/create`, `content/hide`, `section/assign`, `state/assign`, `content/manage_locations`). Einen
Job sehen sein Besitzer, `content/jobs` (alle Jobs) und unbeschränktes `content/remove` (`content/create` bei einer
Kopie), wie auf den Job-Seiten; jeder andere Job antwortet 404 wie ein unbekannter. Mutationen brauchen den Scope
`edit` eines API-Schlüssels.

**Antworten.** Ein Job ohne Prozessdaten des Workers, Stapel und Protokoll (die bleiben auf den Job-Seiten). Fehler:
404 `unknown_type` (ein nicht angebotener Typ), 422 `refused` (der Typ lehnt die Operation ab: fehlender Knoten, kein
Recht, Verschieben in den eigenen Teilbaum), 409 `locked` (ein anderer Job hält den Teilbaum), 409 `conflict`
(Abbrechen eines beendeten Jobs), 403 (`all=true` ohne `content/jobs`). Anlegen und Abbrechen protokolliert die
Engine im Audit (`content.job.create`, `content.job.cancel`).

**Standardmäßig aus.** Pro Siteaccess einschalten:

```ini
[ApiOperationSettings]
EnabledSetList[]=bulk
```

**Später in diesem Bereich:** Importe (CSV, JSON Lines, sqliimport-Quellen) und Exporte (JSON Lines, CSV, signierter
Download) mit Probelauf, die Migrationen von `exp:migration:*` und Fortschritt als Ereignisse.
