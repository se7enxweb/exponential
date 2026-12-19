---
title: Nexus mit beiden Kerneln installieren
audience: dxp-developer, developer
category: dxp-development
order: 1
summary: Exponential Platform Nexus 1.3.0.12 mit dem Kernel von Platform 5 und dem Kernel von Exponential 6 installieren - Voraussetzungen, composer create-project, die Datenbank-URL, exponential:install exponential-media, was die Projektskripte für die Legacy-Seite tun, und die Prüfungen, die zeigen, dass beide Kernel antworten.
keywords: Nexus, Installation, installieren, 1.3.0.12, composer create-project, exponential:install, exponential-media, DATABASE_URL, install-legacy-links, ezpublish:legacy:assets_install, ezpgenerateautoloads, legacy_site, legacy_admin, zwei Kernel, install, dual kernel
type: help
---
# Nexus mit beiden Kerneln installieren

Diese Seite installiert **Exponential Platform Nexus 1.3.0.12** mit beiden Kerneln: Platform 5 und dem Kernel von
Exponential 6. Sie folgt den Schritten, die die CI des Projekts bei jeder Änderung ausführt.

[Nexus mit zwei Kerneln: hier beginnen](README.md)

## Inhalt

1. [Voraussetzungen](#voraussetzungen)
2. [Das Projekt anlegen](#das-projekt-anlegen)
3. [Die Datenbank wählen](#die-datenbank-wählen)
4. [Die Demo installieren](#die-demo-installieren)
5. [Was die Projektskripte tun](#was-die-projektskripte-tun)
6. [Beide Kernel prüfen](#beide-kernel-prüfen)
7. [Verwandte Seiten](#verwandte-seiten)

## Voraussetzungen

| Was | Version |
|---|---|
| PHP | 8.4, 8.5 oder 8.6 |
| PHP-Erweiterungen | `gd`, `curl`, `intl`, `xsl`, `xml`, `mbstring`, `ctype`, `iconv`, `zip` und der Treiber Ihrer Datenbank (`pdo_mysql` und `mysqli`, `pdo_pgsql` und `pgsql` oder `pdo_sqlite` und `sqlite3`) |
| Datenbank | MariaDB 10.11 oder MySQL, PostgreSQL 16 oder SQLite (alle drei werden in der CI getestet) |
| Composer | 2 |
| Node.js und Yarn | für die Frontend-Assets der Plattform-Seite |

Beide Kernel nutzen dasselbe PHP und dieselbe Datenbankverbindung: Der Kernel von Exponential 6 hat die Treiber für
`mysqli`, `pgsql` und `sqlite3`, der Kernel der Plattform die PDO-Treiber.

## Das Projekt anlegen

Nennen Sie immer die Version: Das Repository trägt auch Tags der Upstream-Mediensite, und ein `create-project` ohne
Version kann einen davon wählen.

```bash
composer create-project se7enxweb/exponential-platform-nexus:1.3.0.12 nexus
cd nexus
```

Composer installiert den Kernel von Exponential 6 nach `ezpublish_legacy/` (das `ezpublish-legacy-dir` der
`composer.json` des Projekts), Legacy Bridge 5 (`se7enxweb/legacy-bridge ^5.0.15`) und den v5-Datenbank-Übersetzer
1.0.2, der in `ezpublish_legacy/extension/sevenx_exponential_platform_v5_database_translator` landet.

## Die Datenbank wählen

Setzen Sie `DATABASE_URL` in `.env.local`. Der Kernel von Exponential 6 liest dieselbe Verbindung über Legacy
Bridge 5; Sie konfigurieren sie nicht zweimal.

```bash
# MariaDB or MySQL
DATABASE_URL="mysql://nexus:secret@127.0.0.1:3306/nexus?serverVersion=10.11.0-MariaDB&charset=utf8mb4"
# PostgreSQL
DATABASE_URL="postgresql://nexus:secret@127.0.0.1:5432/nexus?serverVersion=16&charset=utf8"
# SQLite
DATABASE_URL="sqlite:///%kernel.project_dir%/var/data_dev.db"
```

Lesen Sie bei PostgreSQL vor der ersten Installation die [Hinweise zu PostgreSQL](hinweise-zu-postgresql.md).

## Die Demo installieren

```bash
php bin/console exponential:install exponential-media
```

Der Befehl legt das Schema der Plattform an (`ibexa_*`-Tabellen), die Demo-Inhalte der Mediensite, Exponential Platform
Layouts und die Benutzer. Der Kernel von Exponential 6 braucht keinen eigenen Installer: Über den
[Datenbank-Übersetzer](der-datenbank-uebersetzer.md) arbeitet er mit den Tabellen, die der Befehl gerade angelegt hat.

Bauen Sie danach die Frontend-Assets der Plattform-Seite, wie es die README des Projekts beschreibt (Yarn und
Encore).

## Was die Projektskripte tun

`composer install` und `composer update` führen die Projektskripte aus. Für die Legacy-Seite tun sie Folgendes:

| Schritt | Was er tut |
|---|---|
| `bin/install-legacy-links` | verlinkt den Legacy-Code und die Einstellungen des Projekts nach `ezpublish_legacy/`: die Extension `app`, `settings/override` und die Siteaccess-Einstellungen von `legacy_site`, `legacy_admin` und `ngadminui` |
| `ezpublish:legacy:assets_install --symlink --relative` | veröffentlicht die Designs, Skripte und Bilder von Exponential 6 unter `public/` |
| `ezpublish:legacybundles:install_extensions --relative` | verlinkt die Legacy-Extensions, die Bundles mitbringen |
| `ezpublish:legacy:script bin/php/ezpgenerateautoloads.php` | erzeugt die Autoload-Arrays von Exponential 6 |

Wenn Sie Composer mit `--no-scripts` ausgeführt haben, führen Sie dieselben Schritte von Hand aus:

```bash
php bin/install-legacy-links
php bin/console assets:install --symlink --relative public
php bin/console ezpublish:legacy:assets_install --symlink --relative --force public
php bin/console ezpublish:legacybundles:install_extensions --relative
php bin/console ngsite:symlink:project
php bin/console ezpublish:legacy:script bin/php/ezpgenerateautoloads.php
php bin/console cache:clear
```

## Beide Kernel prüfen

Liefern Sie das Projekt aus (`public/` als Document Root) und öffnen Sie:

| Adresse | Kernel | Erwartet |
|---|---|---|
| `/` | Platform 5 | die Startseite der Mediensite mit ihren Layouts |
| `/adminui/login` | Platform 5 | die Anmeldung der Admin UI |
| `/legacy_site/` | Exponential 6 | das Legacy-Frontend |
| `/legacy_admin/user/login` | Exponential 6 | die Anmeldung der Legacy-Administration |

Veröffentlichen Sie dann ein Testobjekt in `/legacy_admin/` und finden Sie es in der Admin UI, und umgekehrt. Das ist
dieselbe Prüfung, die die CI ausführt: Inhalte, die jeder Kernel schreibt und der andere liest.

## Verwandte Seiten

- [Siteaccesses und Legacy-Einstellungen](siteaccesses-und-legacy-einstellungen.md)
- [Der Datenbank-Übersetzer](der-datenbank-uebersetzer.md)
- [Hinweise zu PostgreSQL](hinweise-zu-postgresql.md)
- [Installation mit dem Skeleton](../installation-mit-dem-skeleton.md)
- [Webserver einrichten](../webserver-einrichten.md)
- [Freie Dokumentation](../../freie-dokumentation.md): Diese Seite darf unter der GNU FDL 1.3 frei kopiert, übersetzt und verbessert werden.

<!-- exp-partner-block:start -->
**Werden Sie Exponential-Partner.** Partner teilen ihre Informationen, stellen Mittel bereit, geben Beiträge zurück
und entwickeln die Produkte mit uns, und so wächst Exponential. Eine Partner-Website und ein Dashboard sind für Mitte
2027 geplant: Werden Sie noch heute Partner, damit wir schneller wachsen und neue Funktionen früher liefern. Beginnen
Sie mit [Partner: hier beginnen](../../partner/partner-hier-beginnen.md) und
[Wie Sie sich bewerben](../../partner/wie-sie-sich-bewerben.md).
<!-- exp-partner-block:end -->
