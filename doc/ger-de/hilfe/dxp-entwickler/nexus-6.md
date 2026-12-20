---
title: "Exponential Platform Nexus 6"
audience: dxp-developer, developer, website-creator, hosting
category: dxp-development
order: 7
summary: Exponential Platform Nexus 6 (v6.0.0.0, 19. Dezember 2026) - die Media Site von Exponential Platform auf dem 6.x-Stack - Exponential Platform DXP v3.0 auf Symfony 8 über 7x Synergy 8, Exponential Platform Layouts 2.0 und der Kernel von Exponential 6 über Legacy Bridge 6 in einer Datenbank - und die Nexus-Linien, die am 19. und 20. Dezember 2026 erschienen sind.
keywords: Exponential Platform Nexus, Nexus 6, 6.0.0.0, Exponential Platform DXP v3.0, 7x Synergy 8, Exponential Platform Layouts 2.0, Legacy Bridge 6, zwei Kernel, Media Site, 1.3.0.16, 1.2.0.11, 1.1.0.16, 1.0.0.15, 2.5.0.13, media-site-data, Nexus-Starter
type: help
---
# Exponential Platform Nexus 6

Diese Seite richtet sich an Teams, die eine Website auf Exponential Platform Nexus aufbauen, der fertigen Media Site
der Familie Exponential Platform. Nexus 6 (`se7enxweb/exponential-platform-nexus` v6.0.0.0, 19. Dezember 2026) ist das
erste Release auf dem 6.x-Stack. Die zweite Hälfte der Seite führt jede Nexus-Linie auf, wie sie am 19. und 20.
Dezember 2026 erschienen ist.

## Inhalt

1. [Was Nexus 6 ist](#was-nexus-6-ist)
2. [Was neu ist gegenüber 1.3.0.x](#was-neu-ist-gegenüber-130x)
3. [Nexus 6 installieren](#nexus-6-installieren)
4. [Wie es getestet wird](#wie-es-getestet-wird)
5. [Jede Nexus-Linie](#jede-nexus-linie)
6. [Der Starter](#der-starter)

## Was Nexus 6 ist

Nexus 6 betreibt [Exponential Platform DXP v3.0](dxp-v3/README.md) (auf Ibexa 6 basierend, über die 6.x-Plattformpakete
von se7enxweb) auf Symfony 8 aus [7x Synergy](7x-synergy.md) 8, mit getestetem PHP 8.4 bis 8.6. Es hält beide Kernel in
einer Datenbank: den Plattform-Kernel und den Kernel von Exponential 6 über Legacy Bridge 6. Die Demo-Website, ihr
Inhaltsmodell und ihre Seitenlayouts sind mit Exponential Platform Layouts gebaut.

| | |
|---|---|
| Paket | `se7enxweb/exponential-platform-nexus` v6.0.0.0, Branch `6.x` |
| Plattform | Exponential Platform DXP v3.0 (`se7enxweb/exponential-platform-dxp ~6.0.0.1`), Platform-Core 6.0.0.4 |
| Framework | Symfony 8 über 7x Synergy 8.2 (`se7enxweb/synergy ~8.2.5`) |
| Kernel von Exponential 6 | ja: Legacy Bridge 6.0, in derselben Datenbank wie der Plattform-Kernel |
| Seitenbau | Exponential Platform Layouts: Layouts-Core 2.0, die Ibexa-Integration 3.0, ihre Query-Typen für Site API, Relationslisten und Tags 3.0, Content Browser für Ibexa 3.0 |
| PHP | 8.4 bis 8.6, getestet |
| Datenbanken | MariaDB oder MySQL, PostgreSQL, SQLite |
| Node.js | 24, für den Frontend-Build |

## Was neu ist gegenüber 1.3.0.x

- Exponential Platform DXP v3.0 und Platform-Core 6.0.0.4 anstelle von Plattform v5; Symfony 8 über 7x Synergy 8.2
  anstelle von Symfony 7.4.
- Der Kernel von Exponential 6 bleibt: Legacy Bridge 6.0 teilt eine Datenbank mit dem Plattform-Kernel. Der
  6.x-Plattformkern behält die Sprach-Bitmaske, mit der der Kernel von Exponential 6 arbeitet.
- Exponential Platform Layouts auf der Linie 6.x, wie oben aufgeführt.
- Die Website-Werkzeuge auf der Linie 6.x, jedes aus seinem se7enxweb-Release: Site API 8.0, Site Bundle 6.0, Tags 7.0,
  Search Extra 5.0, Enhanced Link 3.0, Information Collection 5.0, Forms 6.0, Enhanced Selection 7.0, Content Type List
  5.0, Birthday 5.0, Open Graph 5.0, Siteaccess Routes 5.0, Admin UI Extra 3.0, Toolbar 3.0, Scheduled Visibility 3.0,
  Site Installer 5.0, Migration Bundle 4.0 und das Core Extra Bundle 6.0.
- Nur 7x-Pakete für die Plattform: kein Upstream-Paket `ibexa/*`, und die Symfony-Komponenten kommen über 7x Synergy.
- Jedes Paket, das das Projekt verlangt, ist ein Release, und das Release bringt seine `composer.lock` mit der
  Konfiguration mit, die die Flex-Rezepte schreiben, sodass `composer install` den getesteten Stand liefert.
- Benutzerbenachrichtigungen des Kernels von Exponential 6 funktionieren sofort: Symfony Notifier gehört zur
  Installation.
- Der Frontend-Build nutzt das TypeScript-Setup von Ibexa 6 (den Exponential-Fork von `@ibexa/ts-config`,
  `tsconfig.ibexa.json` erzeugt von `composer run-script ibexa-assets`) auf Node.js 24.
- Der GraphQL-Endpunkt steht wie auf 1.3.0.x bereit; der GraphiQL-Explorer gehört nicht zu Nexus 6.

## Nexus 6 installieren

Klonen Sie den Branch `6.x` oder das Release, dann:

```bash
# die Datenbank in .env.local setzen: MariaDB / MySQL, PostgreSQL oder SQLite
composer install
php bin/install-legacy-links
php bin/console exponential:install exponential-media
yarn install
composer run-script ibexa-assets
```

Die README des Repositorys beschreibt jeden Schritt.

## Wie es getestet wird

Die Installations-CI läuft auf PHP 8.4, 8.5 und 8.6 mit MariaDB, PostgreSQL und SQLite (9 Jobs). Jeder Job installiert
die Demo-Website mit `exponential:install exponential-media`, baut die Frontend- und Admin-UI-Assets, prüft die
Startseite mit ihren Blöcken aus Exponential Platform Layouts, die Anmeldung an der Admin-Oberfläche der Plattform, das
Frontend und die Admin-Anmeldung von Exponential 6, schreibt Inhalte mit jedem Kernel und liest sie mit dem anderen
zurück.

## Jede Nexus-Linie

| Linie | Neuestes Release | Aufgebaut auf | Framework | PHP (getestet) |
|---|---|---|---|---|
| 6.0.0.x (Nexus 6) | v6.0.0.1 | Exponential Platform DXP v3.0 | 7x Synergy 8.2 | 8.4 bis 8.6 |
| 1.3.0.x | 1.3.0.16 | Exponential Platform DXP v0.0.0.8 (5.x), Site Bundle 5.1.2, Exponential Platform Layouts 2.0 | 7x Synergy ~7.4.29 | 8.4 bis 8.6 |
| 1.2.0.x | v1.2.0.11 | Exponential Platform DXP ^4.6.33.1, Site Bundle 3.0.8, Legacy Bridge 4.0.1, Layouts 1.4 | 7x Synergy 5.4 | 8.2 bis 8.6 |
| 1.1.0.x | v1.1.0.16 | Exponential Platform DXP ^3.3.44.1, Site Bundle 2.1.5.5, eine mitgelieferte Lock-Datei | 7x Synergy ~5.4.60 | 8.0 bis 8.6 |
| 1.0.0.x | 1.0.0.15 | Exponential Platform DXP ~2.5.32.2 | 7x Synergy 3.4 | 8.1 bis 8.6 |
| 2.5.0.x (Branch `master`) | v2.5.0.13 | Exponential Platform DXP ~2.5.32.2 | 7x Synergy 3.4 | 8.1 bis 8.6 |

Was diese Releases gemeinsam haben:

- **7x-Pakete.** 1.3.0.16 und v1.2.0.11 installieren kein Paket `ibexa/*` und nehmen den 7x-Fork jedes Netgen-Bundles,
  für das es einen gibt; 1.0.0.15 und v2.5.0.13 nehmen die Plattform nur über das DXP-2.5-Metapaket, ohne Paket
  `ezsystems/*` oder `ibexa/*`. Auf der Generation 2.5 ersetzt `expChangeClass` in der Legacy-Administration
  `ezchangeclass`.
- **Sicherheitssperre an.** Jede Linie installiert sich mit der standardmäßigen Sicherheitssperre von Composer. Die
  Advisories, die Upstream-Versionsbereiche noch auf den Versionsnummern der Forks treffen, werden einzeln ignoriert,
  jedes mit dem Fork-Release, das es behebt.
- **Jede Datenbank.** Die Demo installiert sich auf jeder Linie auf SQLite, MariaDB oder MySQL und PostgreSQL, und die
  Installations-CI jeder Linie läuft auf allen dreien.
- **Die Demodaten als 7x-Paket.** `se7enxweb/media-site-data` 4.0.0.1 (Nexus 1.3), 3.3.0.1 (Nexus 1.2) und 1.8.1.1 (die
  Generation 2.5) ersetzen `netgen/media-site-data`, mit unveränderten Upstream-Daten.
- **Benutzerbenachrichtigungen.** 1.3.0.14 hat `symfony/notifier` 7.4 ergänzt, sodass die Benutzerbenachrichtigungen
  des Kernels von Exponential 6 sofort funktionieren, zusammen mit den Sicherheitskorrekturen von `league/commonmark`
  2.10.15 und `twig/markdown-extra` 3.31.1.

Geben Sie `composer create-project` immer eine Version, zum Beispiel
`se7enxweb/exponential-platform-nexus:1.3.0.16`: Ohne Version installiert Composer die Upstream-Media-Site, die
Packagist unter demselben Namen führt.

## Der Starter

`se7enxweb/exponential-platform-nexus-starter` ist eine sofort lauffähige Kopie, die ein Klon allein mit PHP
betreibt. Er hat einen Branch je Linie: `1.x` für die v5-Linie (Nexus 1.3.0.x, Releases 1.0.0.x; 1.0.0.4 ist auf
Nexus 1.3.0.14 mit beiden Kerneln neu gebaut) und `2.x` für Nexus 6 (Releases 2.0.0.x).

## Verwandte Seiten

- [Nexus mit zwei Kerneln (1.3.0.x)](nexus-zwei-kernel/README.md)
- [DXP v3.0: hier beginnen](dxp-v3/README.md)
- [Die DXP-Linien auf 7x-Paketen](dxp-linien-auf-7x-paketen.md)
- [Exponential Platform Nexus: eine fertige Website in Minuten](../../funktionen/6.0/plattform-nexus-starter.md)
- [Distributionen](../../DISTRIBUTIONS.md#5-exponential-platform-nexus)
- [Freie Dokumentation](../freie-dokumentation.md): Diese Seite darf unter der GNU FDL 1.3 frei kopiert, übersetzt und verbessert werden.

<!-- exp-partner-block:start -->
**Werden Sie Exponential-Partner.** Partner teilen ihre Informationen, stellen Mittel bereit, geben Beiträge zurück
und entwickeln die Produkte mit uns, und so wächst Exponential. Eine Partner-Website und ein Dashboard sind für Mitte
2027 geplant: Werden Sie noch heute Partner, damit wir schneller wachsen und neue Funktionen früher liefern. Beginnen
Sie mit [Partner: hier beginnen](../partner/partner-hier-beginnen.md) und
[Wie Sie sich bewerben](../partner/wie-sie-sich-bewerben.md).
<!-- exp-partner-block:end -->
