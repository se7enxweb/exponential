---
title: Konsolenbefehle der Multi-Kernel Bridge
audience: developer, admin, hosting
summary: Jeder exponential:kernel-Konsolenbefehl der Exponential Platform Multi-Kernel Bridge mit Zweck, Argumenten, Optionen und Beispielen - add, list, doctor, status, run, remove, conformance, sync-users, cache:purge, advisories:refresh, system:apply, hub und die Routenbefehle list, add, remove, match und export - dazu die Exit-Codes und die Plandateien, die jede Änderung schreibt.
keywords: exponential:kernel:add, exponential:kernel:list, exponential:kernel:doctor, exponential:kernel:status, exponential:kernel:run, exponential:kernel:remove, exponential:kernel:conformance, exponential:kernel:sync-users, exponential:kernel:cache:purge, exponential:kernel:advisories:refresh, exponential:kernel:system:apply, exponential:kernel:hub, exponential:kernel:route:list, exponential:kernel:route:add, exponential:kernel:route:remove, exponential:kernel:route:match, exponential:kernel:route:export, --kernel-version, --dry-run, --apply-system, --purge, Exit-Codes, Plandatei, Konsole, exit codes, plan file, console
type: guide
---
# Konsolenbefehle

[MKB-Anleitung](README.md) · Zurück: [Installation auf jeder Plattformlinie](installation.md) · Weiter: [WordPress](wordpress.md)

Jeder Befehl liegt in der eigenen Konsole der Plattform (`bin/console`, auch unter 2.5) unter `exponential:kernel:`.
Jeder hat eine `--help` mit Beispielen. Befehle, die etwas ändern, schreiben zuerst einen Plan, akzeptieren `--dry-run`
(den Plan ausgeben, nichts ändern) und `--plan-file=<file>` und fragen nach einer Bestätigung, sofern Sie nicht `--yes`
übergeben.

## Inhalt

| Befehl | Was er tut |
|---|---|
| [`exponential:kernel:add`](#exponentialkerneladd) | Fügt eine Kernel-Instanz hinzu, im Prozess, wo sie passt, sonst über Proxy |
| [`exponential:kernel:list`](#exponentialkernellist) | Listet die Instanzen der Website auf |
| [`exponential:kernel:doctor`](#exponentialkerneldoctor) | Prüft die Einrichtung und gibt aus, wie jeder Befund zu beheben ist |
| [`exponential:kernel:status`](#exponentialkernelstatus) | Instanzen, wie Routen Antworten behandeln, ob Upstreams über Proxy antworten |
| [`exponential:kernel:run`](#exponentialkernelrun) | Führt die eigene Befehlszeile der Instanz aus (wp-cli, artisan, drush ...) und ihren Cron |
| [`exponential:kernel:remove`](#exponentialkernelremove) | Entfernt eine Instanz; behält ihre Daten, außer mit `--purge` |
| [`exponential:kernel:conformance`](#exponentialkernelconformance) | Führt die Konformitätsprüfungen eines Profils gegen eine Instanz über Proxy aus |
| [`exponential:kernel:sync-users`](#exponentialkernelsync-users) | Schreibt die Benutzer-Verknüpfungstabelle einer Instanz aus ihrer Rollenzuordnung |
| [`exponential:kernel:cache:purge`](#exponentialkernelcachepurge) | Leert die Cache-Tags einer Instanz auf jeder Cache-Ebene |
| [`exponential:kernel:advisories:refresh`](#exponentialkerneladvisoriesrefresh) | Aktualisiert die Fork-Nachweisliste der dokumentiert ignorierten Sicherheitsmeldungen |
| [`exponential:kernel:system:apply`](#exponentialkernelsystemapply) | Installiert den erzeugten PHP-FPM-Pool einer Instanz und lädt PHP-FPM neu |
| [`exponential:kernel:hub`](#die-gemeinsame-ebene-hub) | Die gemeinsame Ebene: die Zusammenfassungstabelle installieren, einen Feed importieren |
| [`exponential:kernel:route:*`](#die-routenbefehle) | Routen auflisten, hinzufügen, entfernen, zuordnen und exportieren |

## exponential:kernel:add

Fügt eine Instanz eines fremden Kernels hinzu. Das Argument ist der Kernel: `wordpress`, `laravel`, `drupal`,
`symfony-app`, `joomla`, `codeigniter`, `exponential`, `generic`, `plone`, `wsgi`, `asgi` oder `rack`.

```bash
bin/console exponential:kernel:add wordpress --path=/blog --dry-run
bin/console exponential:kernel:add drupal --kernel-version=11 --path=/portal --dry-run
bin/console exponential:kernel:add laravel --kernel-version=13 --name=shop --path=/shop --pool-user=shop --apply-system --yes
bin/console exponential:kernel:add joomla --kernel-version=6 --set joomla-release=6.2.2 --set joomla-sha256=<sha256> --host=community.example.com
bin/console exponential:kernel:add generic --name=app --upstream-url=http://127.0.0.1:8000 --path=/app --identity=oidc
```

| Option | Bedeutung |
|---|---|
| `--name` | Name der Instanz (Standard: der Name des Kernels) |
| `--kernel-version` | Fremde Version oder Versionsbedingung (`--version` belegt die Konsole selbst) |
| `--mode` | `auto` (Standard), `in-process` oder `proxy`. Im Prozess wird verweigert, wo die Matrix Proxy vorgibt |
| `--path`, `--host` | Pfad- oder Host-Mounts, wiederholbar |
| `--fallback-position` | Position in der Fallback-Kette, `last` oder `none` |
| `--root` | Das Wurzel- oder Dokumentverzeichnis des fremden Kernels |
| `--upstream-url` | Proxy-Adresse: `unix:///run/php-fpm/x.sock`, `tcp://host:port` oder `http://host:port` |
| `--script-filename` | Front-Controller des fremden Kernels (FastCGI) |
| `--public-base-url` | Öffentliche Basis-URL des Upstreams |
| `--identity` | `assertion` (Standard), `oauth`, `oidc` oder `none`; siehe [Identität](identitaet.md) |
| `--oauth-issuer`, `--oauth-redirect-uri`, `--legacy-root` | Für `oauth` und `oidc`: der Aussteller, die Weiterleitungs-URIs und das Exponential-Wurzelverzeichnis, das den Client registriert |
| `--routing` | `bundle` (Standard) oder `edge` (der Webserver routet; siehe `route:export`) |
| `--db`, `--db-mode`, `--db-dsn`, `--table-prefix` | Datenbank-Engine (erkannt), `same`, `separate` oder `config`, die URL für die Vorabprüfungen (standardmäßig `env:DATABASE_URL`), das Tabellenpräfix (`<short kernel>_<name>_`) |
| `--site-php`, `--pool-php`, `--pool-user`, `--site` | Das PHP der Website, das PHP und der Systembenutzer des Pools, der Name der Website in Pool- und Socket-Namen |
| `--apply-system` | Proxy-Modus: installiert zusätzlich den erzeugten PHP-FPM-Pool, testet die Konfiguration des Masters und lädt ihn neu |
| `--no-composer` | Überspringt den Composer-Schritt (die Pakete sind bereits installiert) |
| `--set key=value` | Eine Einstellung der Bridge, wiederholbar |

Der Plan listet die Pakete, Tabellen, Routen, den Pool und die zu setzenden Umgebungsvariablen auf. Jeder Schritt lässt
sich rückgängig machen; ein fehlschlagender Schritt macht die vorherigen rückgängig, den neuesten zuerst. `kernel:add`
verweigert eine Version, die das installierte Profil als entfernt markiert oder nicht aufführt, und warnt vor einer als
veraltet markierten.

## exponential:kernel:list

```bash
bin/console exponential:kernel:list
bin/console exponential:kernel:list --format=json      # table, json oder yaml
```

## exponential:kernel:doctor

Prüft die Einrichtung und sagt, wie jeder Befund zu beheben ist: die Routentabelle, die Modus-Entscheidungen gegen die
[Kompatibilitätsmatrix](kompatibilitaetsmatrix.md), die Grundsatzprüfung (kein Plattformpaket verlangt einen fremden
Kernel, das Bundle oder eine Bridge), die Versionen mitgelieferter Bibliotheken, die Vendor-Trennung von Kerneln über
Proxy, das Pool-PHP von Instanzen über Proxy, den Lebenszyklus der Profile und das letzte Konformitätsergebnis, eine
`oidc`-Instanz, deren Aussteller noch kein OpenID Connect anbietet, und ignorierte Composer-Sicherheitsmeldungen gegen
die dokumentierte Fork-Nachweisliste.

```bash
bin/console exponential:kernel:doctor
bin/console exponential:kernel:doctor blog -v          # eine Instanz, ausführlich
```

## exponential:kernel:status

Zeigt jede Instanz, wie ihre Routen Antworten behandeln (Präfix entfernt, Inhalt umgeschrieben oder durchgereicht) und
ob ein Upstream über Proxy eine Verbindung beantwortet. Exit-Code 5, wenn einer das nicht tut.

```bash
bin/console exponential:kernel:status
bin/console exponential:kernel:status --format=json --timeout=1
```

## exponential:kernel:run

Führt die eigene Befehlszeile einer Instanz mit ihrer Umgebung aus, bei einer Instanz über Proxy mit dem PHP und dem
Benutzer ihres Pools: wp-cli für WordPress, artisan für Laravel, drush für Drupal, die Joomla-Konsole, `bin/console`
einer Symfony-Anwendung, spark für CodeIgniter. Code außerhalb von Composer zu installieren wird verweigert.

```bash
bin/console exponential:kernel:run blog -- plugin list
bin/console exponential:kernel:run shop --cron                 # die fälligen Cron-Jobs der Instanz
bin/console exponential:kernel:run shop --cron --print-timer   # systemd-Units, die sie alle 5 Minuten ausführen
bin/console exponential:kernel:run shop --print -- migrate     # die Befehlszeile ausgeben, statt sie auszuführen
```

## exponential:kernel:remove

```bash
bin/console exponential:kernel:remove news --dry-run                  # was entfernt würde
bin/console exponential:kernel:remove news --yes                      # nur die Registrierung (--keep-data, der Standard)
bin/console exponential:kernel:remove news --purge                    # fragt nach dem Namen
bin/console exponential:kernel:remove news --purge --yes --confirm-name=news --apply-system
bin/console exponential:kernel:remove news --refuse-if-data           # Exit 2, solange Verzeichnisse oder Tabellen existieren
```

Der Standard nimmt die Instanz, ihre Routen und ihren Platz in der Fallback-Kette heraus; Dateien, Tabellen, der Pool
und die Composer-Pakete bleiben. `--purge` sichert zuerst nach `var/multi-kernel/backup/<time>-<name>/`: die
Konfigurationsdatei, einen Dump der Tabellen mit dem Präfix der Instanz (`tables.sql`) und eine `manifest.json`. Dann
werden die Verzeichnisse der Instanz innerhalb des Projekts dorthin verschoben, die Tabellen gelöscht und, mit
`--apply-system`, auch ihre installierte Pool-Datei dorthin verschoben. Verzeichnisse außerhalb des Projekts oder mit
einer anderen Instanz geteilte und eine eigene Datenbank der Instanz rührt das Bundle nie an. Ein fehlschlagender
Schritt macht die vorherigen rückgängig.

Bridges ergänzen, was nur sie wissen: WordPress mit `--db-mode=separate`, Laravel (`.env`), Drupal
(`EXP_MKB_<NAME>_DB_URL`) und Joomla (`configuration.php`) entfernen mit `--purge` die Tabellen der eigenen Datenbank der Instanz, die
zuvor in die Sicherung gedumpt werden. Ein Purge verschiebt außerdem die erzeugte Pool-Datei und die Signaturschlüssel
der Instanz (`var/multi-kernel/system/<name>/`, `var/multi-kernel/secrets/<name>-*`) in die Sicherung. Die eigene
Datenbank der Plattform wird nie geleert.

## exponential:kernel:conformance

Führt die Prüfungen des Profils der Instanz über den eigenen Proxy-Pfad der Plattform aus, dazu die Regeln der Bridge:
eine Korrelations-ID, keine Hop-by-Hop-Header, Cookies auf den öffentlichen Pfad beschränkt, keine internen
Weiterleitungen, eine fehlende Seite bleibt ein 404, und ein Latenzbudget für das p95. Siehe
[Profile und Konformität](profile-und-konformitaet.md).

```bash
bin/console exponential:kernel:conformance shop
bin/console exponential:kernel:conformance shop --samples=50 --format=json --report=var/conformance-shop.json
bin/console exponential:kernel:conformance legacy6 --profile-file=vendor/se7enxweb/exponential-platform-multi-kernel-profile-exponential/platform.yaml
```

## exponential:kernel:sync-users

Schreibt die Verknüpfungstabelle einer Instanz: jeden aktivierten Plattformbenutzer mit den Upstream-Rollen, die ihm die
Rollenzuordnung der Instanz gibt, nach `var/multi-kernel/links/<instance>.json`. Nur die Benutzer-ID, der Login und die
zugeordneten Rollen verlassen die Plattform; Benutzer, denen die Zuordnung keine Rolle gibt, werden als nicht verknüpft
aufgeführt. Siehe [Identität](identitaet.md#rollenzuordnungen).

```bash
bin/console exponential:kernel:sync-users blog --dry-run
bin/console exponential:kernel:sync-users blog --format=json
```

## exponential:kernel:cache:purge

Leert die Cache-Tags einer Instanz auf jeder konfigurierten Ebene auf einmal: den HTTP-Cache der Plattform, Varnish
(xkey), den Antwort-Cache von Velocity und Cloudflare. Tags werden so angegeben, wie der Upstream sie gesendet hat; der
Befehl versieht sie mit dem Namensraum `<instance>.<tag>`. Siehe [Caching und Leeren](caching-und-leeren.md).

```bash
bin/console exponential:kernel:cache:purge blog --tag=post-42
bin/console exponential:kernel:cache:purge shop --tag=product-7 --tag=category-3 --format=json
```

## exponential:kernel:advisories:refresh

Baut die Fork-Nachweisliste neu auf, mit der der Doctor ignorierte Composer-Sicherheitsmeldungen vergleicht, und zwar
nach `config/exponential_multi_kernel/fork-evidence.json`, die der Doctor dann der Kopie im Bundle vorzieht. Committen
Sie sie mit dem Projekt. Siehe [Sicherheit](sicherheit.md#sicherheitsmeldungen-und-die-fork-nachweisliste).

```bash
bin/console exponential:kernel:advisories:refresh --from=/path/to/composer.json --dry-run
bin/console exponential:kernel:advisories:refresh --from=https://raw.githubusercontent.com/... --token-env=GITHUB_TOKEN
```

## exponential:kernel:system:apply

Installiert den erzeugten PHP-FPM-Pool einer Instanz in das Pool-Verzeichnis der PHP-Version (Plesk-, Debian- oder
RHEL-Aufteilung), führt den Konfigurationstest des Masters aus und lädt ihn sanft neu. Ein fehlschlagender Test legt die
vorherige Datei zurück, bevor irgendetwas neu geladen wird; eine Pool-Datei, die nicht von diesen Befehlen geschrieben
wurde, wird nie ersetzt.

```bash
bin/console exponential:kernel:system:apply shop --dry-run
bin/console exponential:kernel:system:apply shop --pool-php=8.4 --yes
```

## Die gemeinsame Ebene: hub

`exponential:kernel:hub install` legt die Zusammenfassungstabelle an; `exponential:kernel:hub import <instance>
--feed=<url or file>` importiert einen Atom- oder JSON-Feed als Zusammenfassungen dieser Instanz (`--type`, Standard
`article`; `--visibility` `public`, `members`, `editors` oder `private`; `--prune` entfernt Zusammenfassungen, die den
Feed verlassen haben). Schalten Sie die Ebene in der Konfiguration ein und importieren Sie ihre Routen:

```yaml
# config/packages/exponential_multi_kernel.yaml
exponential_multi_kernel:
    hub:
        enabled: true
        menu:
            - { title: Home, url: / }
            - { title: Staff, url: /staff, visibility: editors }
# config/routes/exponential_multi_kernel_hub.yaml
exponential_multi_kernel_hub:
    resource: '@ExponentialMultiKernelBundle/Resources/config/routing/hub.yaml'
```

```bash
bin/console exponential:kernel:hub install
bin/console exponential:kernel:hub import blog --feed=https://blog.example.com/feed.json --prune
```

## Die Routenbefehle

| Befehl | Was er tut |
|---|---|
| `exponential:kernel:route:list [--format=table\|json\|yaml]` | Die Routen in der Reihenfolge der Zuordnung; Legacy erscheint als Fallback-Zeile |
| `exponential:kernel:route:add <name> --upstream=<instance> --path=/x` | Fügt eine Route hinzu (`--path-pattern`, `--host`, `--method`, `--priority`, `--routing=bundle\|edge`, `--strip-prefix`); die Tabelle wird geprüft, bevor sie geschrieben wird |
| `exponential:kernel:route:remove <name>` | Entfernt eine Route |
| `exponential:kernel:route:match <url> [--method=GET] [--host=...] [--format=text\|json\|yaml]` | Zeigt, welche Route und welcher Upstream eine Adresse bedienen würden, ohne Nebenwirkungen |
| `exponential:kernel:route:export --server=apache\|nginx\|caddy\|velocity [--output=<file>] [--check]` | Schreibt die mit `routing: edge` markierten Routen in der Reihenfolge des Matchers für den Webserver; `--check` führt den eigenen Konfigurationstest des Servers an einer Wegwerfkopie aus |

```bash
bin/console exponential:kernel:route:add blog-feed --upstream=blog --path=/feed --priority=10
bin/console exponential:kernel:route:add docs --upstream=docs --host=docs.example.com --routing=edge
bin/console exponential:kernel:route:match https://www.example.com/blog/hello --format=json
bin/console exponential:kernel:route:export --server=nginx --check
```

Die Apache-Ausgabe verwendet mod_rewrite und wird auch von LiteSpeed gelesen; Caddy deckt FrankenPHP ab; Velocity
übernimmt ganze Hosts nur über HTTP. Plattform-Routen werden zuerst zugeordnet (`routing.platform_routes_first`,
standardmäßig eingeschaltet), dann die Mounts, dann die Fallback-Kette.

## Exit-Codes

| Code | Bedeutung |
|---|---|
| 0 | OK |
| 1 | Fehler |
| 2 | Verweigert, nichts geändert |
| 3 | Zurückgerollt |
| 4 | Zurückrollen unvollständig |
| 5 | Warnungen |
