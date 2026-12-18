---
title: Siteaccesses und Legacy-Einstellungen in Nexus
audience: dxp-developer, developer
category: dxp-development
order: 2
summary: Die Siteaccesses von Exponential Platform Nexus 1.3.0.12 - legacy_site und legacy_admin in legacy_group mit eng-GB und ger-DE neben den Siteaccesses der Plattform - wo die INI-Einstellungen von Exponential 6 im Projekt liegen, welche Einstellungen das Projekt einspeist und wie Sie eigene ergänzen.
keywords: Siteaccess, legacy_site, legacy_admin, legacy_group, eng-GB, ger-DE, ibexa_siteaccess.yaml, ez_publish_legacy.yaml, eingespeiste Einstellungen, src/LegacySettings, settings/override, ActiveExtensions, site.ini, Nexus, zwei Kernel, injected settings, dual kernel
type: help
---
# Siteaccesses und Legacy-Einstellungen in Nexus

In Exponential Platform Nexus 1.3.0.12 teilen sich die Plattform und der Kernel von Exponential 6 eine
Siteaccess-Liste. Diese Seite zeigt, welcher Siteaccess zu welchem Kernel gehört und wo die Einstellungen jedes
Kernels liegen.

[Nexus mit zwei Kerneln: hier beginnen](README.md)

## Inhalt

1. [Die Siteaccesses](#die-siteaccesses)
2. [Wo die Einstellungen liegen](#wo-die-einstellungen-liegen)
3. [Einstellungen, die das Projekt einspeist](#einstellungen-die-das-projekt-einspeist)
4. [Extensions des Kernels von Exponential 6](#extensions-des-kernels-von-exponential-6)
5. [Eigenes ergänzen](#eigenes-ergänzen)
6. [Verwandte Seiten](#verwandte-seiten)

## Die Siteaccesses

`config/app/packages/ibexa_siteaccess.yaml` führt sie alle auf:

| Siteaccess | Gruppe | Kernel | Adresse |
|---|---|---|---|
| `fh_eng` (Standard), `bold_eng`, `bold_ger` | `frontend_group`, `fh_group`, `bold_group` | Platform 5 | die Demo-Frontends |
| `adminui` | `admin_group` | Platform 5 | `/adminui/` |
| `legacy_site` | `legacy_group` | Exponential 6 | `/legacy_site/` |
| `legacy_admin` | `legacy_group` | Exponential 6 | `/legacy_admin/` |

`legacy_group` gibt beiden Legacy-Siteaccesses die Sprachen **`eng-GB`** und **`ger-DE`**, dieselben Sprachen wie
die Demo-Inhalte. Legacy Bridge 5 übergibt eine Anfrage an einen Siteaccess dieser Gruppe an den Kernel von
Exponential 6; jede andere Anfrage bleibt bei der Plattform.

## Wo die Einstellungen liegen

Der Kernel von Exponential 6 liest INI-Dateien, wie immer. Das Projekt hält sie in `src/` und verlinkt sie mit
`bin/install-legacy-links` nach `ezpublish_legacy/`, sodass ein `composer install` sie nie überschreibt:

| Im Projekt | Verlinkt als |
|---|---|
| `src/LegacySettings/override/` | `ezpublish_legacy/settings/override` (globale Overrides) |
| `src/ezpublish_legacy/app/settings/siteaccess/legacy_site/` | `ezpublish_legacy/settings/siteaccess/legacy_site` |
| `src/ezpublish_legacy/app/settings/siteaccess/legacy_admin/` | `ezpublish_legacy/settings/siteaccess/legacy_admin` |
| `src/ezpublish_legacy/app/settings/siteaccess/ngadminui/` | `ezpublish_legacy/settings/siteaccess/ngadminui` |
| `src/ezpublish_legacy/app/` | `ezpublish_legacy/extension/app` (die eigene Legacy-Extension des Projekts) |
| `src/LegacyRoot/var/site/storage/` | `ezpublish_legacy/var/site/storage` (der Speicher des Kernels von Exponential 6) |

`legacy_admin` übernimmt die meisten Administrationseinstellungen (Inhalte, Menüs, Dashboard, Design, Bilder,
Overrides, Werkzeugleiste) von `ngadminui`: Das Skript verlinkt diese Dateien in sein Verzeichnis.

Bearbeiten Sie die Dateien in `src/` und leeren Sie danach die Caches:

```bash
php bin/console ezpublish:legacy:script bin/php/ezcache.php --clear-all
php bin/console cache:clear
```

## Einstellungen, die das Projekt einspeist

`config/packages/ez_publish_legacy.yaml` speist einige INI-Werte von der Symfony-Seite ein, für jede Legacy-Anfrage:

| Einstellung | Wert | Warum |
|---|---|---|
| `site.ini [SiteSettings] DefaultAccess` | `legacy_site` | der Standard-Siteaccess der Legacy-Seite |
| `site.ini [SiteAccessSettings] HostMatch` | `uri` | der Siteaccess ist das erste Pfadsegment |
| `site.ini [SiteSettings] SiteList`, `[SiteAccessSettings] AvailableSiteAccessList` | `site`, `legacy_site`, `legacy_admin` | die Siteaccesses, die der Legacy-Kernel kennt |
| `file.ini [ClusteringSettings] FileHandler` | `eZFSFileHandler` | einfacher Dateispeicher, kein DFS |

Eingespeiste Werte gelten global für den Prozess. Legen Sie einen Wert, der sich zwischen `legacy_site` und
`legacy_admin` unterscheiden muss, in die INI-Datei dieses Siteaccess, nicht in die eingespeisten Einstellungen.

## Extensions des Kernels von Exponential 6

Das globale Override `site.ini.append.php` aktiviert die Legacy-Extensions. **Der Datenbank-Übersetzer steht an
erster Stelle**:

```ini
[ExtensionSettings]
ActiveExtensions[]=sevenx_exponential_platform_v5_database_translator
ActiveExtensions[]=app
...
```

Er setzt die Aliase der Datenbankimplementierung, bevor eine andere Extension eine Verbindung öffnet
([Der Datenbank-Übersetzer](der-datenbank-uebersetzer.md)). Lassen Sie ihn an erster Stelle, wenn Sie Extensions
ergänzen.

## Eigenes ergänzen

- **Eine Legacy-Extension**: Legen Sie sie unter `src/ezpublish_legacy/` ab oder binden Sie sie mit Composer ein,
  tragen Sie sie in `ActiveExtensions[]` unterhalb des Übersetzers ein und erzeugen Sie die Autoloads neu
  (`php bin/console ezpublish:legacy:script bin/php/ezpgenerateautoloads.php`).
- **Ein weiterer Legacy-Siteaccess**: Tragen Sie ihn in `ibexa_siteaccess.yaml` ein (Liste und `legacy_group`), in
  die eingespeisten `SiteList` und `AvailableSiteAccessList`, geben Sie ihm ein Einstellungsverzeichnis unter
  `src/ezpublish_legacy/app/settings/siteaccess/` und einen Link in `bin/install-legacy-links`.
- **Eine weitere Sprache**: Legen Sie sie in der Admin UI oder der Legacy-Administration an (eine Datenbank, also
  sehen beide Kernel sie) und tragen Sie sie bei den Sprachen der Siteaccess-Gruppe ein.

## Verwandte Seiten

- [Nexus mit beiden Kerneln installieren](nexus-mit-beiden-kerneln-installieren.md)
- [Siteaccesses: site und admin](../siteaccesses-site-und-admin.md)
- [Legacy Bridge](../../../funktionen/6.0/legacy-bridge.md)
- [Freie Dokumentation](../../freie-dokumentation.md): Diese Seite darf unter der GNU FDL 1.3 frei kopiert, übersetzt und verbessert werden.

<!-- exp-partner-block:start -->
**Werden Sie Exponential-Partner.** Partner teilen ihre Informationen, stellen Mittel bereit, geben Beiträge zurück
und entwickeln die Produkte mit uns, und so wächst Exponential. Eine Partner-Website und ein Dashboard sind für Mitte
2027 geplant: Werden Sie noch heute Partner, damit wir schneller wachsen und neue Funktionen früher liefern. Beginnen
Sie mit [Partner: hier beginnen](../../partner/partner-hier-beginnen.md) und
[Wie Sie sich bewerben](../../partner/wie-sie-sich-bewerben.md).
<!-- exp-partner-block:end -->
