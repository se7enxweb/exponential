---
title: Eine bestehende Website mit der Multi-Kernel Bridge nach Exponential migrieren
audience: developer, admin, hosting
summary: Pfad A der Exponential Platform Multi-Kernel Bridge - eine bestehende WordPress-, Drupal-, Joomla-, Laravel-, CodeIgniter-, Symfony-, Plone-, Python-, Ruby- oder ältere Exponential-Website kommt in drei Stufen unter Exponential Platform: unverändert hinter der Plattform über ihre Bridge und ihr Profil, ihre Inhalte in wiederholbaren Stufen mit 7x SQLI Import in einem Exponential-6.0.15-Siteaccess nach Exponential (Probelauf, Lauf, Status, Bericht, Wiederholen, Rückgängig), am Ende reines Exponential ohne MKB; nummerierte Schritte, Befehle, Prüfungen und Rückweg in jeder Stufe und was von Hand geschieht.
keywords: Migration, migrieren, bestehende Website, Pfad A, Stufen, WordPress, Drupal, Joomla, Laravel, CodeIgniter, Symfony-Anwendung, Plone, Exponential als Ziel, exponential:kernel:add, exponential:kernel:remove, route:remove, SQLi Import, sqliimport, ext:sqliimport:run, Probelauf, rückgängig, undo, retry, report, wxr, Exponential 6.0.15, Siteaccess, dev-main, Rückweg, reines Exponential, migration, existing site, rollback
type: guide
---
# Eine bestehende Website migrieren (Pfad A)

[MKB-Anleitung](README.md) · Anderer Pfad: [Neue Website installieren](neue-site-installieren.md) · Nachschlagen: [Konsolenbefehle](konsolenbefehle.md)

Eine bestehende Website kommt in drei Stufen unter Exponential Platform. Jede Stufe hat ihre Prüfungen und ihren
Rückweg, und auf jeder Stufe dürfen Sie so lange bleiben, wie Sie möchten.

## Inhalt

1. [Welcher Pfad ist meiner?](#welcher-pfad-ist-meiner)
2. [Vorab](#vorab)
   - [Den Import-Siteaccess einrichten](#den-import-siteaccess-einrichten)
3. [Stufe A1: die Website unverändert betreiben](#stufe-a1-die-website-unverändert-hinter-exponential-platform-betreiben)
4. [Stufe A2: Inhalte in Stufen importieren](#stufe-a2-inhalte-in-wiederholbaren-stufen-nach-exponential-importieren)
5. [Stufe A3: reines Exponential](#stufe-a3-reines-exponential-die-mkb-wird-nicht-mehr-gebraucht)
6. [Hinweise je Plattform](#hinweise-je-plattform)
7. [Befehl oder Handarbeit](#befehl-oder-handarbeit)

## Welcher Pfad ist meiner?

| Sie haben heute | Sie möchten | Ihr Pfad |
|---|---|---|
| Eine laufende Website in WordPress, Drupal, Joomla, Laravel, CodeIgniter, einer Symfony-Anwendung, Plone, Python, Ruby, irgendeine HTTP-Anwendung oder eine ältere Exponential-Website | Exponential Platform jetzt davor, die Inhalte Schritt für Schritt in Exponential und am Ende (wenn Sie wollen) reines Exponential ohne MKB | **Pfad A: diese Seite** |
| Noch nichts (ein neues Projekt) | Eine neue Exponential-Platform-Website mit MKB und einem oder mehreren fremden Kerneln vom ersten Tag an | **[Pfad B: neue Website installieren](neue-site-installieren.md)** |
| Ein bestehendes Exponential-Platform-Projekt | Einen fremden Kernel hinzufügen | [Pfad B](neue-site-installieren.md), ab Schritt 3 |

```
Stufe A1  die Website unverändert hinter Exponential Platform (MKB-Bridge + Profil)
   |          Rückweg: exponential:kernel:remove <name> --yes   (behält alle Dateien und Tabellen)
Stufe A2  ihre Inhalte in wiederholbaren Stufen nach Exponential (SQLi Import: Probelauf, Lauf, Bericht, Wiederholen, Rückgängig)
   |          Rückweg je Stufe: ./console ext:sqliimport:undo <lauf> --wait ; Route zurück mit exponential:kernel:route:add
Stufe A3  reines Exponential: Instanz, Bridge und (wenn gewünscht) Bundle entfernen - die MKB wird nicht mehr gebraucht
```

## Vorab

### Das Release Ihrer Plattformlinie

Bundle und Bridges tragen je Linie dieselbe Nummer, die Profile `1.0.0.0` für jede Linie; die Tags haben kein `v`.

| Plattformlinie | Zweig | Release | Composer-Constraint | PHP | Registrierung |
|---|---|---|---|---|---|
| DXP 6.x | `6.x` | 1.4.0.0 | `~1.4.0.0` | 8.4+ | Symfony Flex |
| DXP 5.x | `5.x` | 1.3.0.0 | `~1.3.0.0` | 8.3+ | Flex |
| DXP 4.6 | `4.x` | 1.2.0.0 | `~1.2.0.0` | 7.4 bis 8.5 | Flex |
| DXP 3.3 | `3.x` | 1.1.0.0 | `~1.1.0.0` | 8.0+ | Flex |
| DXP 2.5 | `2.x` | 1.0.0.0 | `~1.0.0.0` | 7.4+ | ohne Flex: `bin/mkb-install` |
| jede Linie (Profile) | `1.x` | 1.0.0.0 | `~1.0.0.0` | | kommt mit der Bridge |

Pakete: das Bundle `se7enxweb/exponential-platform-multi-kernel-bundle`; die Bridges
`se7enxweb/exponential-platform-wordpress-bridge`, `-laravel-bridge`, `-drupal-bridge`, `-joomla-bridge`,
`-symfony-app-bridge`, `-codeigniter-bridge` (jede verlangt ihr Profil); die Profile `generic` und `exponential`
brauchen keine Bridge. Kein Plattform-Release verlangt das Bundle. Die Konfiguration steht in
`config/packages/exponential_multi_kernel.yaml` (2.5: `app/config/exponential_multi_kernel.yml`). Exit-Codes aller
`exponential:kernel:*`-Befehle: `0` OK, `1` Fehler, `2` abgelehnt (nichts geändert), `3` zurückgerollt,
`4` Rückrollen unvollständig, `5` Warnungen.

### Das Import-Werkzeug: SQLi Import in einer Exponential-6.0.15-Website mit Siteaccess

Die MKB selbst überträgt **keine Inhalte** nach Exponential. Sie leitet weiter, meldet Leser an, trennt Cookies und
leert Caches. Ihre optionale gemeinsame Ebene (`exponential:kernel:hub import`) speichert nur **Zusammenfassungen**
(Titel, Link, Datum) für Menü und Suche, keine Inhaltsobjekte.

Inhalte importiert **7x SQLI Import** ([`se7enxweb/sqliimport`](https://github.com/se7enxweb/sqliimport), 2.0.8;
[Kommandozeile](https://github.com/se7enxweb/sqliimport/blob/master/doc/cli.md),
[Quellen](https://github.com/se7enxweb/sqliimport/blob/master/doc/sources.md)), die Massenimport-Erweiterung von
Exponential 6. Die Voraussetzung, klar gesagt:

- **Eine Exponential-6.0.15-Installation mit einem Siteaccess für die Zielwebsite.** Jeder Befehl von SQLi Import
  läuft im Wurzelverzeichnis dieser Installation, gegen einen Siteaccess, mit `-s <siteaccess>`. In einem
  Exponential-Platform-Projekt ist das der **mitgelieferte Exponential-6-Kernel** (`ezpublish_legacy/`), den die
  [Legacy-Bridge](../../../eng-us/features/6.0/legacy-bridge.md) betreibt; er teilt sich die Datenbank mit der
  Plattform, was SQLi Import veröffentlicht, ist also Inhalt der Plattform. Verwendet wird `se7enxweb/exponential`
  **`dev-main`** (die Linie 6.0.15 in Entwicklung; `v6.0.14` ist das neueste Tag).
- Die Erweiterungen `expqueue` (Auftragswarteschlange; ihre Worker verarbeiten jeden Lauf) und `expui`, aktiv in
  diesem Siteaccess (oder nur im Admin-Siteaccess).
- PHP 8.0+ mit `json`, `mbstring`, `dom`, `xmlreader` (`zip` für Tabellen). MySQL/MariaDB, PostgreSQL, SQLite oder
  Oracle.
- Exponential Platform **DXP** (`exponential-platform-dxp-skeleton`) bringt **keinen** Exponential-6-Kernel mit.
  Für die Importstufen nehmen Sie **Exponential Platform Legacy** (`se7enxweb/exponential-platform-legacy`, Linien
  2.5, 3.3, 4.6, 5.0) oder eine Nexus-Linie mit Exponential 6 (1.2.0.x oder älter), oder Sie führen die Importe in
  einer eigenständigen Exponential-6.0.15-Installation auf derselben Datenbank aus.

#### Den Import-Siteaccess einrichten

Einmal, vor dem ersten Import:

1. **Exponential-6-Kernel im Projekt.** Platform-Legacy-Projekte verlangen `se7enxweb/exponential` über
   `se7enxweb/legacy-bridge` (`^2.1` auf 2.5, `^3.0` auf 3.3, `^4.0` auf 4.6, `^5.0` auf 5.0). Auf die Linie 6.0.15:
   `composer require "se7enxweb/exponential:dev-main"` (bei `minimum-stability: stable` mit `dev-main@dev`). Eine
   bestehende Exponential-6-Website ohne Plattform verbindet die Legacy-Bridge:
   `composer require --update-with-all-dependencies "se7enxweb/legacy-bridge"`, dann
   `php bin/console exponential:legacy:init` (2.5: `ezpublish:legacy:init`).
2. **Den Siteaccess zuerst sichtbar machen.** Wurzelknoten der Zielwebsite, ihr Siteaccess in `site.ini`
   (`[SiteAccessSettings] AvailableSiteAccessList[]` / `SiteList[]`, Zuordnung), auf der Plattformseite `legacy_admin`
   in `list` und `site_group` des Siteaccess mit `legacy_mode: true` (gibt `exponential:legacy:init` aus und schreibt
   es), die Rechte der anonymen Rolle; dann Caches leeren und die Adresse öffnen. Importieren Sie nur in einen
   Siteaccess, den Sie schon sehen.
3. **Erweiterung installieren**, falls sie fehlt: `composer require se7enxweb/sqliimport:^2.0`. Die
   `settings/cronjob.ini` von Exponential 6.0.15 führt den Cron-Teil `sqliimport` bereits.
4. **Aktivieren:** `expqueue`, `expui`, `sqliimport` in `ActiveExtensions[]` von
   `settings/override/site.ini.append.php`, oder nur im Admin-Siteaccess in `ActiveAccessExtensions[]`.
5. **Autoloads:** `php bin/php/ezpgenerateautoloads.php -e` (im Legacy-Wurzelverzeichnis).
6. **Tabellen** (beide idempotent): `./console ext:expqueue:install-schema`, dann
   `./console ext:sqliimport:install-schema`; prüfen mit `./console ext:sqliimport:install-schema --check`.
7. **Cron:** die Warteschlange jede Minute, für den Siteaccess mit der Erweiterung:
   `* * * * * cd /pfad/zum/legacy && php runcronjobs.php -q -s admin expqueue` (der Teil `expqueue` führt auch den
   Tick von SQLi Import aus; `php runcronjobs.php -q sqliimport` nur, wenn die Worker als systemd-Dienst laufen).
8. **Caches:** `php bin/php/ezcache.php --clear-tag=ini` und `php bin/php/ezcache.php --clear-id=template,template-override`.
9. **Prüfen:** `./console ext:sqliimport:list -s admin` antwortet (eine leere Liste ist in Ordnung). Im
   Plattformprojekt auch über die Bridge:
   `php bin/console exponential:legacy:script extension/sqliimport/bin/php/list.php --siteaccess=admin`.

Alle Befehle heißen `./console ext:sqliimport:<name>` im Exponential-6-Wurzelverzeichnis, mit `-s <siteaccess>`;
als root mit `--allow-root-user`. Exit-Codes: `0` Erfolg, `1` Fehler, `2` nichts zu tun.

## Stufe A1: die Website unverändert hinter Exponential Platform betreiben

Ziel: Die Plattform wird die Eingangstür (Routing, signierte Identität, Cookie-Trennung, ein Leeren); die
bestehende Website läuft weiter wie bisher, in ihrem eigenen Prozess.

**Vorher (von Hand):** Dateien und Datenbank der bestehenden Website sichern, `exponential_multi_kernel.yaml`
kopieren, falls vorhanden. Notieren Sie die Adresse der Website (PHP-FPM-Socket oder HTTP-Adresse) und ihre Dokumentwurzel.

1. **Bundle installieren** (Release Ihrer Linie; hier 6.x):
   `composer require se7enxweb/exponential-platform-multi-kernel-bundle:~1.4.0.0`.
   Nur DXP 2.5: `~1.0.0.0`, dann `bin/mkb-install register --dry-run`, `bin/mkb-install register`, `bin/mkb-install config`.
2. **Bridge der Plattform installieren** (holt ihr Profil; keine für generic, Plone, Python, Ruby oder Exponential):
   `composer require se7enxweb/exponential-platform-wordpress-bridge:~1.4.0.0`, dann `bin/console exponential:kernel:doctor`.
   Auf 2.5: `bin/mkb-install register 'Exponential\MultiKernel\WordPress\ExponentialWordPressBridgeBundle'`.
3. **Die Instanz gegen die laufende Website planen, zuerst als Probelauf.** Im Proxy-Modus auf die bestehende
   Website zeigen, dann ändert sich in ihr nichts. Optionen von `exponential:kernel:add`: `--mode=proxy`,
   `--upstream-url` (`unix:///run/php-fpm/x.sock`, `tcp://host:port`, `http://host:port`), `--script-filename`,
   `--root`, `--public-base-url`, `--path`/`--host`, `--no-composer`, `--db-mode=same|separate|config`, `--table-prefix`.
   ```bash
   # jede laufende Website über HTTP, unverändert (Profil generic; auch Python, Ruby, Plone)
   bin/console exponential:kernel:add generic --name=altsite --upstream-url=http://127.0.0.1:8000 \
       --host=www.example.com --dry-run
   # eine PHP-Website in ihrem eigenen PHP-FPM-Pool
   bin/console exponential:kernel:add generic --name=altsite --upstream-url=unix:///run/php-fpm/altsite.sock \
       --script-filename=/var/www/altsite/index.php --path=/ --dry-run
   # eine ältere Exponential-Website
   bin/console exponential:kernel:add exponential --name=archiv --mode=proxy \
       --upstream-url=http://127.0.0.1:8081 --host=archiv.example.com --dry-run
   # WordPress über seine Bridge, mit seinen vorhandenen Tabellen
   bin/console exponential:kernel:add wordpress --name=blog --path=/blog --mode=proxy \
       --table-prefix=wp_ --set reconfigure=1 --no-composer --dry-run
   ```
   Der Plan nennt Pakete, Tabellen, Routen, den PHP-FPM-Pool und die zu setzenden Umgebungsvariablen. Nichts
   ändert sich. Mit einer Bridge (statt `generic`) bekommt die Website auch den Begleiter, der die signierte Identität
   prüft und Rollen zuordnet.
4. **Anwenden:** derselbe Befehl ohne `--dry-run`, mit `--yes`. Schlägt ein Schritt fehl, werden die vorigen
   rückgängig gemacht (Exit-Code `3`). `--apply-system` (oder später `exponential:kernel:system:apply <name> --yes`)
   installiert einen erzeugten PHP-FPM-Pool, testet die Konfiguration und lädt neu. Setzen Sie die ausgegebenen
   Umgebungsvariablen.
5. **Ältere Exponential-Ziele:** `prefix_cookies: true` an der Instanz (beide Seiten nutzen `eZSESSID`).
6. **Den öffentlichen Host auf die Plattform zeigen (von Hand):** DNS oder virtueller Host. Für Edge-Routen:
   `bin/console exponential:kernel:route:export --server=apache|nginx|caddy|velocity --check`.
7. **Prüfen:** `exponential:kernel:list`, `exponential:kernel:status`, `exponential:kernel:route:match <url>`,
   `exponential:kernel:conformance <name>`, `exponential:kernel:doctor`.
8. **Wahlweise die alte Website in der Plattform auffindbar machen** (Zusammenfassungen, keine Inhalte):
   `bin/console exponential:kernel:hub install`, dann
   `bin/console exponential:kernel:hub import blog --feed=https://blog.example.com/feed.json --prune`.

**Rückweg von A1:** `bin/console exponential:kernel:remove <name> --dry-run`, dann `--yes` (nur die Registrierung:
Instanz, Routen und Platz in der Fallback-Kette; Dateien, Tabellen, Pool und Pakete bleiben). DNS oder virtuellen
Host zurück auf die alte Website (von Hand). `composer remove` für Bridge und Bundle, wenn keine Instanz sie mehr
nutzt (2.5: zuerst `bin/mkb-install unregister`).

Sie dürfen auf Stufe A1 dauerhaft bleiben.

## Stufe A2: Inhalte in wiederholbaren Stufen nach Exponential importieren

Ziel: die Inhalte Abschnitt für Abschnitt nach Exponential bringen, jeden Abschnitt prüfen, seine Route der
Plattform übergeben und jede Stufe zurücknehmen können. Voraussetzung: der
[Import-Siteaccess](#den-import-siteaccess-einrichten).

**Die Quelle von SQLi Import je Plattform** (heute vorhanden):

| Bestehende Website | Quelle (Format) | Was sie liest |
|---|---|---|
| WordPress | `wxr` | die WordPress-Exportdatei (Werkzeuge, Exportieren): Beiträge, Seiten, Kategorien, Schlagwörter, Bilder, eigene Felder |
| Drupal | `drupal` | die Website über JSON:API (`/jsonapi/node/<typ>`) |
| Joomla | `joomla` | der CSV-Export der Beitragstabelle oder J2XML |
| Ältere Exponential-Website | `exponential_site` (REST) oder `ezpkg` (Paket `.ezpkg`) | Remote-IDs bleiben, erneute Läufe aktualisieren |
| WooCommerce- oder Shopify-Shop | `woocommerce`, `shopify` (Produkt-CSV), `google_merchant` | Produkte |
| Laravel, CodeIgniter, Symfony-Anwendung | `sql`, `rest_api`, `json`/`ndjson`, `csv` | keine eigene Quelle; Sie wählen Tabellen oder Endpunkte |
| Plone, Python, Ruby, jede HTTP-Website | `rest_api`, `json`, `sitemap` + `webpage` | |
| Jede Website | `csv`, `xml`, `rss`, `markdown`, `media`, `spreadsheet`, `yaml` ... | rund 60 Quellen im Katalog |

**Handler:** `mapping` (Standard: Quellfelder auf Attribute einer Inhaltsklasse, mit Transformationen wie
`richtext`, `image`, `date`) und `datatable` (Zeilen in eine Datentabelle von Exponential 6.0.15). Alles andere
schreibt eine Website selbst: eine **Quelle** (`expImportSourceInterface`), einen **Handler**
(`expImportHandlerInterface`: `identifier()`, `label()`, `schema()`, `open()`, `process()`, `close()`) oder eine
Transformation (`expImportTransformInterface`), siehe
[handlers.md](https://github.com/se7enxweb/sqliimport/blob/master/doc/handlers.md). Handler von 1.x
(`ISQLIImportHandler`, `SQLIImportAbstractHandler`) laufen über die Kompatibilitätsschicht weiter;
`./console ext:sqliimport:migrate-1x` (ohne `--apply` nur Bericht) übernimmt Handler, Zeitpläne und Verlauf.

**Eine Importstufe, nummeriert** (je Abschnitt wiederholen):

1. **Den Import anlegen** in der Administration (Imports, Katalog, Format, Neuer Import): Quelle (Datei, Adresse
   oder der Name eines Geheimnisses aus Setup > Secrets, nie ein Passwort als Option), Zuordnung (Klasse,
   Elternknoten, Schlüsselfeld / Remote-ID wie `drupal-{id}` oder `joomla-{id}`, damit erneute Läufe aktualisieren),
   Verarbeitung (Konfliktregel `overwrite`, `merge`, `fill_empty` oder `skip`; Tage, in denen ein Lauf rückgängig
   gemacht werden kann), Vorschau. *(Von Hand: Importe entstehen im Editor der Administration.)*
2. **Probelauf** (veröffentlicht nichts): `./console ext:sqliimport:run <import> --dry-run --wait -s admin`
   (`--max-rows=<n>` für eine Stichprobe).
3. **Lauf:** `./console ext:sqliimport:run <import> --wait -s admin` (ohne `--wait` nur eingereiht).
4. **Prüfen:** `./console ext:sqliimport:status <lauf> -s admin`;
   `./console ext:sqliimport:report <lauf> --outcome=failed --output=var/import/run-<lauf>-failed.csv -s admin`;
   den Abschnitt im Siteaccess ansehen (von Hand).
5. **Fehlgeschlagene Datensätze erneut:** `./console ext:sqliimport:retry <lauf> --wait -s admin`.
6. **Synchron halten**, solange die alte Website noch bearbeitet wird: denselben Import erneut laufen lassen oder
   ihm in der Administration einen Zeitplan geben (einmal, alle N Minuten, stündlich, täglich, wöchentlich,
   monatlich, Cron-Ausdruck); der Tick im Cron-Teil `expqueue` reiht fällige Läufe ein.
7. **Den Abschnitt an Exponential übergeben:**
   `bin/console exponential:kernel:route:list`, `bin/console exponential:kernel:route:remove <route>`,
   `bin/console exponential:kernel:route:match <url>` (jetzt die Plattform). Weiterleitungen für geänderte Adressen
   legen Sie von Hand an (URL-Aliase oder Platzhalter in der Administration, oder Regeln im Webserver).
8. **Leeren:** `bin/console exponential:kernel:cache:purge <name> --tag=<tag>` und
   `php bin/php/ezcache.php --clear-id=content`.

**Rückweg einer Importstufe:** `./console ext:sqliimport:undo <lauf> --wait -s admin` (Angelegtes in den
Papierkorb, Aktualisiertes bekommt die Version von vorher als neue Version; danach bearbeitete Objekte bleiben und
werden genannt; einmal je Lauf, innerhalb von `[RunSettings] UndoDays`, Standard 30). Den Abschnitt zurück an die
alte Website: `bin/console exponential:kernel:route:add <route> --upstream=<instanz> --path=/<abschnitt>`. Einen
laufenden Lauf abbrechen: `./console ext:sqliimport:cancel <lauf> -s admin`.

Sie dürfen auf Stufe A2 dauerhaft bleiben.

## Stufe A3: reines Exponential, die MKB wird nicht mehr gebraucht

1. **Letzter Abgleich (von Hand):** die Bearbeitung in der alten Website beenden, jeden Import ein letztes Mal laufen
   lassen, die Berichte prüfen.
2. **Prüfen, dass nichts mehr zur Instanz führt:** `exponential:kernel:route:list` und `route:match`;
   `bin/console exponential:kernel:remove <name> --refuse-if-data` (Exit `2`, solange Verzeichnisse oder Tabellen da sind).
3. **Die Instanz entfernen:**
   ```bash
   bin/console exponential:kernel:remove <name> --dry-run
   bin/console exponential:kernel:remove <name> --yes          # nur die Registrierung, Daten bleiben
   bin/console exponential:kernel:remove <name> --purge --yes --confirm-name=<name> --apply-system
   ```
   `--purge` sichert zuerst nach `var/multi-kernel/backup/<zeit>-<name>/` (Konfiguration, `tables.sql`,
   `manifest.json`), verschiebt dann die Verzeichnisse der Instanz dorthin und löscht ihre Tabellen. Die eigene
   Datenbank der Plattform wird nie geleert.
4. **Pakete entfernen:** `composer remove se7enxweb/exponential-platform-<plattform>-bridge`, dann ohne Instanz
   `composer remove se7enxweb/exponential-platform-multi-kernel-bundle` (2.5: zuerst `bin/mkb-install unregister`).
   *Von Hand:* `config/packages/exponential_multi_kernel.yaml` beiseitelegen.
5. **Die alte Website stilllegen (von Hand):** virtueller Host, Pool außerhalb des Projekts, Datenbankserver - nach
   Ihrer eigenen Sicherung.
6. **Wahlweise:** alte Läufe von SQLi Import entfernen (`./console ext:sqliimport:purge --dry-run`, dann
   `--days=<n>`). Die importierten Inhalte bleiben gewöhnliche Exponential-Inhalte.

**Rückweg von A3:** aus `var/multi-kernel/backup/<zeit>-<name>/` wiederherstellen (von Hand), Bundle und Bridge
wieder verlangen und die Instanz neu hinzufügen (`--set reconfigure=1` nutzt bei WordPress die Tabellen wieder).

## Hinweise je Plattform

| Plattform | Paket | Modus | A1 unverändert | Quelle in A2 | Seite |
|---|---|---|---|---|---|
| WordPress 6, 7 | `exponential-platform-wordpress-bridge` | im Prozess auf MySQL/MariaDB, sonst Proxy | `kernel:add wordpress --mode=proxy --table-prefix=<präfix> --set reconfigure=1` | `wxr` | [WordPress](wordpress.md) |
| Drupal 10 bis 12 | `exponential-platform-drupal-bridge` | 11 im Prozess auf 5.x (Session-Schalter), sonst Proxy | `kernel:add drupal --mode=proxy` | `drupal` | [Drupal](drupal.md) |
| Joomla 5, 6 | `exponential-platform-joomla-bridge` | Proxy auf jeder Linie | `kernel:add joomla` | `joomla` | [Joomla](joomla.md) |
| Laravel 11 bis 13 | `exponential-platform-laravel-bridge` | im Prozess mit Gate `laravel-shared-deps`, sonst Proxy | `kernel:add laravel --mode=proxy` | `sql`, `rest_api`, `json`, `csv` | [Laravel](laravel.md) |
| Symfony-Anwendung 6.4 bis 8 | `exponential-platform-symfony-app-bridge` | im Prozess mit Gate `symfony-app-bundles`, sonst Proxy | `kernel:add symfony-app --mode=proxy` | `sql`, `rest_api`, `json`, `csv` | [Symfony-Anwendungen](symfony-anwendungen.md) |
| CodeIgniter 4 | `exponential-platform-codeigniter-bridge` | im Prozess ab 4.7, Proxy auf 2.5, 3.3, 4.6 | `kernel:add codeigniter --mode=proxy` | `sql`, `rest_api`, `json`, `csv` | [CodeIgniter](codeigniter.md) |
| Generisch, Python, Ruby, Plone | Profil `generic` | nur Proxy | `kernel:add generic --upstream-url=...` | `rest_api`, `json`, `sitemap` + `webpage` | [Generisch, Python, Ruby und Plone](generisch-python-ruby-und-plone.md) |
| Ältere Exponential-Website | Profil `exponential` | nur Proxy, `prefix_cookies: true` | `kernel:add exponential --mode=proxy --upstream-url=...` | `exponential_site` oder `ezpkg` | [Exponential als Ziel](exponential-als-ziel.md) |

## Befehl oder Handarbeit

| Schritt | Per Befehl | Von Hand |
|---|---|---|
| A1 | `composer require`, `exponential:kernel:add/list/status/doctor/conformance/remove`, `bin/mkb-install` (2.5) | Sicherungen, DNS / virtueller Host, die ausgegebenen Umgebungsvariablen |
| Import-Siteaccess | `composer require`, `ezpgenerateautoloads.php`, `ext:expqueue:install-schema`, `ext:sqliimport:install-schema`, `ezcache.php` | Siteaccess-Einstellungen und Wurzelknoten, Aktivierung in der INI, Cron-Zeile |
| A2 je Stufe | `ext:sqliimport:run --dry-run/--wait`, `status`, `report`, `retry`, `undo`, `cancel`, `purge`; `exponential:kernel:route:remove/add/match`, `exponential:kernel:cache:purge` | den Import im Editor anlegen (Quelle, Zuordnung, Konfliktregel), das Ergebnis prüfen, Weiterleitungen, eigene Quelle oder eigener Handler |
| A3 | `exponential:kernel:remove --purge`, `composer remove`, `bin/mkb-install unregister` (2.5) | letzter Abgleich, Konfigurationsdatei beiseitelegen, alten Server stilllegen |
