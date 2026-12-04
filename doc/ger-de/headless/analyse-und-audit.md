# Analyse und Audit

**Worum es geht.** Zwei Bereiche ([Funktionsbereiche](funktionsbereiche.md)) für Dashboards und Compliance-Werkzeuge,
nur lesend: `analytics` (Aufrufzahlen, beliebte Inhalte, Veröffentlichungsaktivität) und `audit` (das Audit-Log, wie
die Audit-Konsole es liest).

| Operation | REST | GraphQL | Richtlinie | Was |
|---|---|---|---|---|
| `analytics.views` | `GET /api/content/v1/analytics/views/{nodeId}` | `analyticsViews` | `analytics/read` | die Aufrufzahl eines Knotens |
| `analytics.popular` | `GET /api/content/v1/analytics/popular[?subtree=2&classes=&limit=10]` | `analyticsPopular` | `analytics/read` | die meistaufgerufenen lesbaren Knoten eines Teilbaums |
| `analytics.publishing` | `GET /api/content/v1/analytics/publishing?from=&to=[&classes=]` | `analyticsPublishing` | `analytics/read` | veröffentlichte Inhalte pro Tag (UTC) und Klasse, jeder Tag des Zeitraums (höchstens 366 Tage) |
| `audit.events` | `GET /api/content/v1/audit/events` | `auditEvents` | `audit/read` | Ereignisse, neueste zuerst, mit den Filtern der Konsole |
| `audit.event` | `GET /api/content/v1/audit/events/{id}` | `auditEvent` | `audit/read` | ein Ereignis |
| `audit.chains` | `GET /api/content/v1/audit/chains` | `auditChains` | `audit/read` | der Zustand der Hash-Kette jedes lesbaren Kanals |

Alle sind intern: einer öffentlichen Anfrage nie gezeigt. `analytics/read` ist eine neue Richtlinien-Funktion (Modul
`analytics`, ohne Ansichten); `audit/read` behält seine Channel-Einschränkung.

**Standardmäßig aus.** Pro Siteaccess einschalten:

```ini
# settings/override/rest.ini.append.php
[ApiOperationSettings]
EnabledSetList[]=analytics
EnabledSetList[]=audit
```

## Hinweise

- **Aufrufzahlen** sind die Summen des Aufrufzählers des Kernels (`ezview_counter`, gefüllt von
  `exp:viewcount:update` aus den Webserver-Logs), keine Zahlen pro Zeitraum.
- **Das Lesen des Audit-Logs wird selbst protokolliert** (`system.audit.read`), wie in der Konsole. Ereignisse werden
  so geliefert, wie die Konsole sie zeigt, nach den Datenschutzregeln von `audit.ini`; der Rohdatensatz und seine Datei
  werden nicht geliefert.
- Ein fehlerhafter Filter ergibt 400 `bad_request` mit seinem Namen.

## Fehler

| HTTP | `code` | Wann |
|---|---|---|
| 400 | `bad_request` | ein fehlerhafter Filter; ein Zeitraum rückwärts oder länger als 366 Tage |
| 401 / 403 | `unauthorized` / `forbidden` | ohne die Richtlinie; `channel=` eines nicht lesbaren Kanals |
| 404 | `not_found` | ein nicht lesbarer Knoten, ein Ereignis eines anderen Kanals oder keines, oder der Bereich ist aus |

## Tests

`tests/tests/kernel/classes/api/expApiAnalyticsAuditOperationsTest.php`.

## Verwandte Seiten

- [Funktionsbereiche: Operationen auf dem Vertrag](funktionsbereiche.md)
