---
title: Nexus 1.3.0.11 auf 1.3.0.12 aktualisieren
audience: dxp-developer, developer, admin
category: dxp-development
order: 6
summary: Die Schritte von Exponential Platform Nexus 1.3.0.11 auf 1.3.0.12, das Release mit zwei Kerneln - sichern, die Projektdateien des Release in Ihr Projekt übernehmen (composer.json, die Legacy-Konfiguration, src/LegacySettings und src/ezpublish_legacy, bin/install-legacy-links), mit Composer aktualisieren, die Legacy-Skripte ausführen, die Caches leeren und beide Kernel prüfen.
keywords: aktualisieren, Upgrade, Update, Nexus, 1.3.0.11, 1.3.0.12, zwei Kernel, composer update, legacy-bridge 5.0.15, Datenbank-Übersetzer, site-bundle 5.1, install-legacy-links, ez_publish_legacy.yaml, legacy_site, legacy_admin, Rücksprung, upgrade, dual kernel, rollback
type: help
---
# Nexus 1.3.0.11 auf 1.3.0.12 aktualisieren

Nexus 1.3.0.12 ergänzt den Kernel von Exponential 6 neben Platform 5. Ihre Inhalte bleiben, wo sie sind: Der Kernel
von Exponential 6 arbeitet über den [Datenbank-Übersetzer](der-datenbank-uebersetzer.md) mit denselben
`ibexa_*`-Tabellen. Die Aktualisierung ist ein Projekt-Update: neue Pakete, neue Konfiguration und die
Legacy-Einstellungen.

[Nexus mit zwei Kerneln: hier beginnen](README.md) · [Versionshinweise](versionshinweise-2026-12-18.md)

## Inhalt

1. [Bevor Sie beginnen](#bevor-sie-beginnen)
2. [Die Projektdateien übernehmen](#die-projektdateien-übernehmen)
3. [Mit Composer aktualisieren](#mit-composer-aktualisieren)
4. [Die Legacy-Seite](#die-legacy-seite)
5. [Caches leeren und prüfen](#caches-leeren-und-prüfen)
6. [Zurückkehren](#zurückkehren)
7. [Verwandte Seiten](#verwandte-seiten)

## Bevor Sie beginnen

- **PHP 8.4, 8.5 oder 8.6** mit der PHP-Erweiterung Ihrer Datenbank für beide Kernel (`mysqli`, `pgsql` oder
  `sqlite3` neben dem PDO-Treiber).
- **Eine Sicherung** der Datenbank, von `var/`, `public/var/` und den Projektdateien, und eine Kopie der Site zum
  Proben.
- **PostgreSQL**: Lesen Sie die [Hinweise zu PostgreSQL](hinweise-zu-postgresql.md); der Übersetzer muss 1.0.2 oder
  neuer sein.

## Die Projektdateien übernehmen

Nexus ist ein Projekt, keine Bibliothek: Das Release ändert Dateien in Ihrem Projekt. Vergleichen Sie Ihr Projekt
mit dem Tag `1.3.0.12` von `se7enxweb/exponential-platform-nexus` und übernehmen Sie diese Änderungen (führen Sie sie
zusammen, wo Sie eigene Änderungen haben):

| Datei | Änderung |
|---|---|
| `composer.json` | setzt `se7enxweb/legacy-bridge ^5.0.15` und `se7enxweb/site-bundle` 5.1.x voraus; das `ezpublish-legacy-dir` (`ezpublish_legacy`); die Legacy-Schritte in den Skripten; das Legacy-Installer-Plugin in `allow-plugins` |
| `config/app/packages/ibexa_siteaccess.yaml` | die Siteaccesses `legacy_site` und `legacy_admin`, die Gruppe `legacy_group` mit `eng-GB` und `ger-DE` |
| `config/packages/ez_publish_legacy.yaml` (neu) | die INI-Werte, die in den Kernel von Exponential 6 eingespeist werden |
| `config/app/services/legacy.yaml` (neu), `config/bundles.php`, `config/app/routes.yaml` | die Bundles, Services und Routen der Legacy Bridge |
| `src/EventListener/LegacyRequestListener.php`, `src/EventListener/LegacyRestListener.php`, `src/EventSubscriber/LegacyInjectedSettingsSubscriber.php` (neu) | die Behandlung von Legacy-Anfragen im Projekt |
| `src/LegacySettings/`, `src/ezpublish_legacy/` (neu) | die Einstellungen von Exponential 6 und die Legacy-Extension `app` des Projekts |
| `bin/install-legacy-links` (neu) | verlinkt die Legacy-Einstellungen und den Legacy-Code nach `ezpublish_legacy/` |

Wenn Ihr Projekt ein Git-Klon von Nexus ist, führen Sie den Tag zusammen:

```bash
git fetch https://github.com/se7enxweb/exponential-platform-nexus.git tag 1.3.0.12
git merge 1.3.0.12
```

## Mit Composer aktualisieren

```bash
composer update
```

Composer installiert Legacy Bridge 5, den Kernel von Exponential 6 nach `ezpublish_legacy/`, den
Datenbank-Übersetzer 1.0.2 und site-bundle 5.1 und führt die Projektskripte aus.

## Die Legacy-Seite

Wenn die Skripte nicht gelaufen sind (zum Beispiel mit `--no-scripts`), führen Sie sie von Hand aus:

```bash
php bin/install-legacy-links
php bin/console ezpublish:legacy:assets_install --symlink --relative public
php bin/console ezpublish:legacybundles:install_extensions --relative
php bin/console ezpublish:legacy:script bin/php/ezpgenerateautoloads.php
```

Danach:

- **Ihre Hostnamen.** Wenn Ihre Siteaccess-Zuordnung Hostnamen verwendet, geben Sie auch `legacy_site` und
  `legacy_admin` ihre Adressen, oder lassen Sie sie wie im Release auf dem ersten Pfadsegment (`/legacy_site/`,
  `/legacy_admin/`).
- **Anmeldung.** Benutzer melden sich an einem Siteaccess von Exponential 6 mit der Richtlinie `user/login` für
  diesen Siteaccess an. Geben Sie den Rollen, die `legacy_site` oder `legacy_admin` erreichen sollen, diese
  Richtlinie.
- **Sprachen.** Wenn Ihre Site andere Sprachen als `eng-GB` und `ger-DE` hat, tragen Sie sie bei den Sprachen von
  `legacy_group` ein.

## Caches leeren und prüfen

```bash
php bin/console ezpublish:legacy:script bin/php/ezcache.php --clear-all
php bin/console cache:clear
```

Prüfen Sie wie die CI des Release:

1. `/` und `/adminui/login` (Platform 5).
2. `/legacy_site/` und `/legacy_admin/user/login` (Exponential 6).
3. Veröffentlichen Sie ein Testobjekt in `/legacy_admin/` und öffnen Sie es in der Admin UI; legen Sie eines in der
   Admin UI an und öffnen Sie es in `/legacy_admin/`.

## Zurückkehren

Das Release ändert das Datenbankschema nicht, deshalb ist die Rückkehr eine Sache des Projekts: Stellen Sie die
Projektdateien und `vendor/` von 1.3.0.11 wieder her (oder checken Sie Ihren vorigen Commit aus und führen Sie
`composer install` aus) und leeren Sie danach die Caches. Inhalte, die Sie zwischenzeitlich mit dem Kernel von
Exponential 6 angelegt haben, liegen in denselben Tabellen und bleiben für die Plattform sichtbar. Spielen Sie die
Sicherung der Datenbank nur zurück, wenn Sie auch diese Inhalte rückgängig machen möchten.

## Verwandte Seiten

- [Nexus mit beiden Kerneln installieren](nexus-mit-beiden-kerneln-installieren.md)
- [Siteaccesses und Legacy-Einstellungen](siteaccesses-und-legacy-einstellungen.md)
- [Ein DXP-Projekt aktualisieren](../dxp-aktualisieren.md)
- [Freie Dokumentation](../../freie-dokumentation.md): Diese Seite darf unter der GNU FDL 1.3 frei kopiert, übersetzt und verbessert werden.

<!-- exp-partner-block:start -->
**Werden Sie Exponential-Partner.** Partner teilen ihre Informationen, stellen Mittel bereit, geben Beiträge zurück
und entwickeln die Produkte mit uns, und so wächst Exponential. Eine Partner-Website und ein Dashboard sind für Mitte
2027 geplant: Werden Sie noch heute Partner, damit wir schneller wachsen und neue Funktionen früher liefern. Beginnen
Sie mit [Partner: hier beginnen](../../partner/partner-hier-beginnen.md) und
[Wie Sie sich bewerben](../../partner/wie-sie-sich-bewerben.md).
<!-- exp-partner-block:end -->
