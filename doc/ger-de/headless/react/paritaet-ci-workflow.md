# Parität in der CI: sieben Datenbanken

> Exponential React · Entwickler- und Betriebshandbuch · [Alle Seiten](README.md)

Der Workflow `.github/workflows/parity.yml` der Erweiterung weist die Parität an einer ganzen frischen Site nach, auf
jeder Datenbank, die Exponential unterstützt. Er installiert das Site-Paket `sevenx_multisite_react` aus dem
Main-Branch des Kernels, setzt diesen Commit der Erweiterung ein, startet den SSR-Dienst mit seinem Antwortcache in
Valkey und dem Webhook des Kernels und vergleicht eine Seitenauswahl mit `exp:react:parity`.

## Wann er läuft

| Auslöser | Umfang |
|---|---|
| Push auf `main`, Pull-Request | Änderungen in `ssr/`, `design/`, `classes/`, `bin/`, `settings/`, `tests/ci/` oder am Workflow |
| nachts, 03:17 UTC | immer: der Main-Branch des Kernels entwickelt sich von selbst weiter |
| von Hand (`workflow_dispatch`) | mit einem optionalen `min`, um eine andere Untergrenze zu probieren |

## Die Matrix

| Datenbank | PHP | Installationsoptionen (Auszug) |
|---|---|---|
| SQLite | 8.5 | `--db=sqlite` |
| MySQL 8.4 | 8.5 | `--db=mysql --db-host=127.0.0.1 --db-port=3306 ...` |
| PostgreSQL 17 | 8.5 | `--db=pgsql ... --db-port=5432` |
| MongoDB 7 | 8.4 | `--db=mongodb ... --db-port=27017` |
| Oracle Free 23 | 8.4 | `--db=oracle ... --db-name=FREEPDB1` |
| SQL Server 2022 | 8.5 | `--db=sqlserver ... --db-trust-server-certificate` |
| Firebird 5 | 8.5 | `--db=firebird ... --db-user=SYSDBA` |

`fail-fast: false`: Jede Datenbank meldet, egal was die anderen tun. Neben jedem Job läuft ein Service-Container mit
Valkey 8.

## Die Schritte

1. Die Datenbank in einem Container starten; Kernel (`main`) und Erweiterung auschecken; PHP und Node.js einrichten;
   Composer.
2. Die von Composer installierte Erweiterung durch diesen Commit ersetzen.
3. Die Site installieren: `php bin/php/install.php <db options> --package=sevenx_multisite_react --url=... --apply
   --no-crontab`. Das Paket baut den SSR-Dienst; hat es das nicht getan, baut ihn der Job
   (`npm run deps && npm run build`).
4. Den eingebauten PHP-Server mit `tests/ci/php-server-router.php` der Erweiterung starten, der `/api/` an
   `index_rest.php` gibt; Startseite (200) und eine GraphQL-Abfrage mit `X-Siteaccess: site` (200) prüfen.
5. Den Webhook des Kernels für den Dienst registrieren:
   `exp:graphql:webhooks --add=react_ssr --url="$SSR_URL/_ssr/webhook" --events=publish,update,trash,delete,move,hide,reveal,clear,layout.publish --apply`;
   das Geheimnis wird maskiert und an den Dienst übergeben.
6. Den SSR-Dienst starten mit `EXP_SSR_SITEACCESS=site`, `EXP_SSR_PATH_PREFIX=/site`, großzügigen Zeitgrenzen
   (`EXP_SSR_API_TIMEOUT_MS`, `EXP_SSR_RENDER_WAIT_MS`, `EXP_SSR_HEAD_TIMEOUT_MS` auf 60000) und
   `EXP_SSR_VALKEY_URL=redis://127.0.0.1:6379/0`; auf `/_ssr/health` warten.
7. Den signierten Ping des Webhooks senden (`--test=react_ssr`); das Protokoll des Dienstes muss
   `"event":"webhook","status":204` zeigen.
8. Parität: die Startseite, `/recipes` und der erste unter `/fitness` gefundene Artikel; ein Vorwärmdurchlauf, dann
   `reactparity.php ... --ssr="$SSR_URL" --min="$PARITY_MIN" --json`.
9. `tests/ci/parity-report.php` gibt eine Zeile pro Seite und eine Markdown-Tabelle in die Job-Zusammenfassung aus und
   lässt den Job scheitern, wenn eine Seite unter der Untergrenze liegt **oder nicht vom SSR-Dienst gerendert wurde**.
10. Immer: die Cache-Zähler (`/_ssr/health`) und das Artefakt `parity-<db>` mit `parity.json` und dem Protokoll des
    Dienstes; bei einem Fehlschlag die letzten Zeilen jedes Protokolls.

## Die Untergrenze

`PARITY_MIN` ist standardmäßig 96 und wird angehoben, sobald sich die Lücken schließen; das Ziel ist 99,9 (die 0,1 %
des Inhabers). Der erste Lauf auf SQLite maß die Startseite mit 96,76 %, `/recipes` mit 98,43 % und einen Artikel mit
98,39 %; das Job-Protokoll führt pro Seite auf, was abweicht („only in media“).

## Einen CI-Job lokal nachstellen

```bash
php bin/php/install.php --db=sqlite --package=sevenx_multisite_react --url=http://127.0.0.1:8080 \
  --password=<admin password> --title="React parity" --apply --no-crontab
php -S 127.0.0.1:8080 -t . extension/sevenx_themes_react/tests/ci/php-server-router.php &
EXP_SSR_SITE_URL=http://127.0.0.1:8080 EXP_SSR_SITEACCESS=site EXP_SSR_PATH_PREFIX=/site \
  node extension/sevenx_themes_react/ssr/dist/server.js &
php extension/sevenx_themes_react/bin/php/reactparity.php --url=http://127.0.0.1:8080/site/ --ssr=http://127.0.0.1:7390 --min=96
```

Nutzen Sie für diese Site einen Wegwerf-Ordner und entfernen Sie ihn danach.

## Siehe auch

- [Das Paritäts-Gate](paritaets-gate.md)
- [Parität: der normalisierte DOM-Vergleich](paritaet-dom-vergleich.md)
- [Paritätsergebnisse festhalten](paritaet-fehlerklassen.md)
- [Leeren mit den Webhooks des Kernels](leeren-und-webhooks.md)
