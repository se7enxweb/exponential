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
`state`, `addlocation`, `removelocation`, `contentexport`, `contentimport`. Paketinstallationen, Audit-Exporte, Handbücher, Übertragungen und Moderation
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
(Abbrechen eines beendeten Jobs), 403 (`all=true` ohne `content/jobs`). Der Download eines Exports: 404 für einen
Job, der kein Export ist, 403 für jeden außer seinem Besitzer oder `content/jobs`, 409 `not_ready`, bevor der Export
fertig ist, 503 `unavailable` ohne Geheimnisspeicher zum Signieren des Downloads. Anlegen und Abbrechen protokolliert die
Engine im Audit (`content.job.create`, `content.job.cancel`).

**Standardmäßig aus.** Pro Siteaccess einschalten:

```ini
[ApiOperationSettings]
EnabledSetList[]=bulk
```

## Exporte und Importe

Zwei weitere Typen derselben Jobs bringen Inhalte hinaus und herein; die Datei eines Exports holt eine signierte Adresse.

| Typ | Parameter | Was |
|---|---|---|
| `contentexport` | `node_id`, `class` (optional), `format` (`jsonl` oder `csv`), `fields` (optional), `language` (optional) | der Teilbaum, wie der Anfragende ihn lesen darf, nur Hauptorte, in Pfadfolge, höchstens `[BulkApiSettings] MaxExportItems` (20000) |
| `contentimport` | `format` (`jsonl` oder `csv`), `data` (der Text, höchstens `MaxImportBytes`, 2 MB), `class`, `parent_node_id`, `update` (bool), `language` (optional) | Objekte einer Klasse unter dem Elternknoten anlegen oder, mit `update`, nach ihrer Remote-ID aktualisieren |

**Datensätze.** Eine Exportzeile (JSON Lines) hat `nodeId`, `objectId`, `remoteId`, `parentNodeId`, `classIdentifier`,
`name`, `language`, `urlAlias`, `published`, `modified` und `fields` (Attributbezeichner => Zeichenkettenformat des
Datentyps, `toString()`). Eine CSV hat dieselben Grundspalten, dann je Feld eine Spalte (aus `fields` oder, mit
`class`, die Attribute der Klasse); ein Wert, der mit `= + - @` beginnt, erhält ein führendes `'` gegen
Tabellenformeln. Ein Import liest dasselbe: JSON-Zeile mit `remoteId` und `fields` (oder die Felder oben), CSV mit
Kopfzeile aus `remoteId` und Attributbezeichnern; Grundspalten werden übergangen, der Formelschutz entfernt. So liest
sich ein Export einer Klasse als Import zurück.

**Der Probelauf eines Imports** liefert den Plan: `rows`, `creates`, `updates`, die gelesenen `columns`, die
`ignored` Spalten, `errorCount` und die ersten 50 `errors` (Zeile und Grund). Anlegen braucht `content/create` der
Klasse unter dem Elternknoten, Aktualisieren `content/edit` jedes Objekts, geprüft als anfragender Benutzer vor dem
Job und erneut vom Worker. Eine Zeile, die im Lauf scheitert, wird übersprungen und im Ergebnis (`errors`) genannt.
Eine Zeile ohne Remote-ID erhält `import:<Job>:<Zeile>`, damit ein nach einem Absturz wiederholter Durchgang sie
nicht doppelt anlegt.

**Der Download.** `bulk.contentJobs.download` (`GET .../content-jobs/{id}/download`) liefert dem Besitzer oder
`content/jobs` eine signierte Adresse der Datei eines fertigen Exports. Sie funktioniert ohne Anmeldung
`[BulkApiSettings] ExportLinkTTL` Sekunden (600): wie ein Passwort behandeln. Signiert mit dem Secret
`api_bulk_export_signing` (beim ersten Gebrauch angelegt); eine veränderte oder abgelaufene Adresse ergibt 403.

## Job-Ereignisse

Solange der Bereich `bulk` eingeschaltet ist, schreibt der Worker jedes Content-Jobs (gestartet über die API, die
Administration oder die Konsole) seinen Fortschritt ins Ereignisjournal:

| Art | Wann |
|---|---|
| `job.started` | der Worker startet den Job oder setzt ihn fort |
| `job.progress` | nach einem Durchgang, höchstens alle 5 Prozent (nie 100) |
| `job.finished` | der Job ist fertig oder abgebrochen (`state`) |
| `job.failed` | der Job ist gescheitert; er kann fortgesetzt werden |

Jedes trägt `data`: `jobId`, `type`, `state`, `done`, `total`, `percent` und `source` (`content`): IDs, Zustände und
Zahlen, nie Parameter oder Ergebnisse. Sie werden sofort geschrieben, nicht erst am Ende des Workers, so dass ein
Client, der `eventsFeed` (Bereich `events`), einer Subscription oder einem Webhook folgt, den Job laufen sieht. Wer sie
hört: die Richtlinie `content/jobs`. Wo niemand zuhört oder der Bereich aus ist, wird nichts vermerkt.

## Migrationen

Der Bereich `migration` (`EnabledSetList[]=migration`, Richtlinie `migration/read`, nie für eine öffentliche Anfrage)
bringt den Stand der Migrationen in den Vertrag. Er übernimmt die GraphQL-Felder, die der Kernel von Hand definiert
hatte, unter denselben Namen, Argumenten, Vorgaben und Typen, so dass GraphQL-Clients weiterarbeiten, und ergänzt REST:

| Operation | REST | GraphQL | Was |
|---|---|---|---|
| `migration.status` | `GET /api/content/v1/migration/status` | `migrationStatus` | Zahlen, Umgebung, Engine, Sperre, Warnungen, Fehler |
| `migration.list` | `GET /api/content/v1/migration?state=&source=` | `migrations(state, source)` | jede gefundene Migration mit ihrem Zustand |
| `migration.runs` | `GET /api/content/v1/migration/runs?limit=&offset=` | `migrationRuns(limit = 20, offset = 0)` | die letzten Läufe, neueste zuerst |
| `migration.run` | `GET /api/content/v1/migration/runs/{id}` | `migrationRun(id)` | ein Lauf und die Migrationen, die er schrieb |

Solange der Bereich an ist, tritt die handgeschriebene Schema-Erweiterung (`expMigrationGraphQLExtension`) zurück,
damit nichts doppelt definiert ist; ist er aus, liefert sie die Felder wie bisher. Ein Unterschied: Wer
`migration/read` nicht hat, sieht die Felder gar nicht mehr (vorher lieferten sie `null` oder eine leere Liste). REST
beantwortet einen fehlenden Lauf mit 404, GraphQL wie bisher mit `null`. Keine Migration läuft über die API: das
bleibt bei der Konsole und Setup > Migrationen, wo die Administration „Bestätigen Sie, dass Sie es sind“ fragt.
