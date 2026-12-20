---
title: "7x Synergy: das PHP-Framework, das 7x pflegt"
audience: dxp-developer, developer
category: dxp-development
order: 53
summary: 7x Synergy (se7enxweb/synergy, 3.4.62 bis 8.2.5) ist das PHP-Framework, das 7x pflegt, um die Tradition der Exzellenz fortzuführen - ein direkter Ersatz für Symfony mit denselben Symfony\-Namensräumen, Nachfolger von se7enxweb/symfony, dessen Linie 3.4 Sicherheitskorrekturen aus dem aktuellen Symfony erhält.
keywords: 7x Synergy, Synergy, se7enxweb/synergy, se7enxweb/symfony, symfony/symfony, Symfony 3.4, Drop-in, replace, Sicherheitskorrekturen, CVE, 3.4.60, 3.4.61, 3.4.62, 5.4.61, 7.4.29, 8.2.5, prime, primer, Framework
type: help
---
# 7x Synergy: das PHP-Framework, das 7x pflegt

**7x Synergy ist das PHP-Framework, das 7x pflegt, um die Tradition der Exzellenz fortzuführen.** Es ist der
Framework-Fork, den 7x als `se7enxweb/symfony` veröffentlicht hat, seit Release 3.4.61 (18. Dezember 2026) unter
eigenem Namen: Das Repository ist [se7enxweb/synergy](https://github.com/se7enxweb/synergy), das Composer-Paket
`se7enxweb/synergy`.

## Inhalt

1. [Ein direkter Ersatz für Symfony](#ein-direkter-ersatz-für-symfony)
2. [Linien und PHP-Versionen](#linien-und-php-versionen)
3. [Installation](#installation)
4. [Umstieg von se7enxweb/symfony](#umstieg-von-se7enxwebsymfony)
5. [Sicherheitskorrekturen in der Linie 3.4](#sicherheitskorrekturen-in-der-linie-34)
6. [Symfony 1.x und 2.x: Primer und Prime](#symfony-1x-und-2x-primer-und-prime)
7. [Verwandte Seiten](#verwandte-seiten)

## Ein direkter Ersatz für Symfony

- **Derselbe Code, dieselben Namensräume.** Der PHP-Namensraum bleibt `Symfony\`; Komponenten, Bundles,
  Konfigurationsschlüssel und Dienstnamen sind die bekannten. Beim Wechsel ändert sich kein Anwendungscode.
- **Ersetzt `symfony/symfony` und die Komponenten.** `se7enxweb/synergy` erklärt, dass es jede `symfony/*`-Komponente
  seiner Linie in der eigenen Version ersetzt; jedes Paket, das `symfony/http-kernel`, `symfony/console` und die
  übrigen verlangt, wird von Synergy erfüllt.
- **Ersetzt `se7enxweb/symfony`.** Ein Projekt, das noch den alten Namen verlangt, wird weiter aufgelöst.

## Linien und PHP-Versionen

Jede Linie ist ein Branch von [se7enxweb/synergy](https://github.com/se7enxweb/synergy) und erscheint als eigene
Versionslinie des einen Pakets `se7enxweb/synergy`. Der Standard-Branch ist `8.2`.

| Branch | Linie | PHP | Neuestes Release | Status |
|---|---|---|---|---|
| `3.4` | Synergy 3.4 (API von Symfony 3.4) | `^5.5.9\|>=7.0.8`, getestet mit 8.0 bis 8.4 | `v3.4.62` (19. Dezember 2026) | von 7x gepflegt, Sicherheitskorrekturen zurückportiert |
| `5.4` | Synergy 5.4 (API von Symfony 5.4) | `>=7.2.5` | `v5.4.61` (19. Dezember 2026) | von 7x gepflegt, Sicherheitskorrekturen zurückportiert |
| `6.4` | Synergy 6.4 (API von Symfony 6.4) | `>=8.1` | `v6.4.54` (19. Dezember 2026) | im Gleichschritt mit Symfony |
| `7.3` | Synergy 7.3 (API von Symfony 7.3) | `>=8.2` | `v7.3.12` (19. Dezember 2026) | von 7x veröffentlicht |
| `7.4` | Synergy 7.4 (API von Symfony 7.4) | `>=8.2` | `v7.4.29` (19. Dezember 2026) | im Gleichschritt mit Symfony |
| `8.0` | Synergy 8.0 (API von Symfony 8.0) | `>=8.4` | `v8.0.18` (19. Dezember 2026) | im Gleichschritt mit Symfony |
| `8.1` | Synergy 8.1 (API von Symfony 8.1) | `>=8.4.1` | `v8.1.17` (19. Dezember 2026) | im Gleichschritt mit Symfony |
| `8.2` (Standard) | Synergy 8.2 (API von Symfony 8.2) | `>=8.4.1` | `v8.2.5` (19. Dezember 2026) | im Gleichschritt mit Symfony |
| `8.3` | Symfony 8.3 | `>=8.4.1` | Branch, noch kein Release | im Gleichschritt mit Symfony |

Die Plattform-Generationen verwenden 3.4 (Exponential Platform Legacy 2.5), 5.4 (DXP 4.6), 7.4 (DXP 5.x) und 8.2
(DXP 6.0): siehe [7x Synergy in Ihrem Projekt](7x-synergy-in-ihrem-projekt.md#eine-linie-pro-plattformgeneration).
Die übrigen Versionsnummern auf Packagist unterhalb dieser Releases (`v4.4.x`, `v7.0.x`, `v6.4.0` bis `v6.4.3`, die
älteren `v5.4.x` und `v3.4.x` usw.) sind die Tags von Symfony, die das Repository aus seiner Geschichte mitbringt.

## Installation

Releases ab 3.4.61 erscheinen als `se7enxweb/synergy`. Verlangen Sie die Linie, auf der Ihr Projekt aufbaut, mit
Tilde, damit es auf dieser Linie bleibt:

```bash
composer require se7enxweb/synergy:"~3.4.62"   # API von Symfony 3.4
composer require se7enxweb/synergy:"~5.4.61"   # API von Symfony 5.4
composer require se7enxweb/synergy:"~7.4.29"   # API von Symfony 7.4
composer require se7enxweb/synergy:"~8.2.5"    # API von Symfony 8.2
```

Jede als `se7enxweb/symfony` veröffentlichte Version bis `v3.4.60` bleibt unter diesem Namen auf Packagist und lässt
sich weiter installieren. Ein Projekt, das die Plattform verlangt (Exponential Platform Legacy 2.5, Nexus 1.0.0.x),
holt das Framework von selbst.

## Umstieg von se7enxweb/symfony

Nachfolger von `se7enxweb/symfony` ist `se7enxweb/synergy`; jede als `se7enxweb/symfony` veröffentlichte Version
bleibt installierbar. Die Adresse `https://github.com/se7enxweb/symfony` leitet auf `se7enxweb/synergy` weiter, Klone
und VCS-Einträge funktionieren also weiter.

3.4.61 hat denselben Code wie 3.4.60; neu ist nur der Paketname (3.4.62 ersetzt zusätzlich
`se7enxweb/symfony-var-dumper`, ohne Codeänderung). Für den Wechsel ersetzen Sie in der `composer.json`
`"se7enxweb/symfony": "~3.4.60"` durch `"se7enxweb/synergy": "~3.4.62"` und führen aus:

```bash
composer update se7enxweb/synergy se7enxweb/symfony
```

## Sicherheitskorrekturen in der Linie 3.4

`v3.4.60` (18. Dezember 2026) portiert **35 CVE-Korrekturen** aus Symfony 5.4, 6.4 und 7.x in die Linie 3.4 zurück,
jede mit Tests aus Symfony oder eigens für 3.4 geschrieben, getestet mit PHP 8.0 bis 8.4. Darunter: HttpFoundation
(vertrauenswürdige Proxys, `IpUtils`, Session-Handler, `FileBag`), HttpKernel (`HttpCache`, `UriSigner`,
Sub-Requests), Routing (der URL-Generator), Security (Remember-me, Session-Migration, Guard), Serializer, Validator,
Yaml und Form (CSRF). Die Versionshinweise nennen jede CVE und jede Verhaltensänderung:
[v3.4.60](https://github.com/se7enxweb/synergy/releases/tag/v3.4.60). `v3.4.61`, das erste Release als
`se7enxweb/synergy`, enthält dieselben Korrekturen ([v3.4.61](https://github.com/se7enxweb/synergy/releases/tag/v3.4.61)).

Die Advisories von Packagist treffen den Fork über sein `replace` von `symfony/*` weiterhin. Projekte führen die
Advisory-IDs mit Begründung in `config.policy.advisories.ignore-id` / `config.audit.ignore`, damit die
Sicherheitssperre von Composer für alles andere eingeschaltet bleibt.

## Symfony 1.x und 2.x: Primer und Prime

Die beiden älteren Framework-Generationen gehen in eigenen Repositorys weiter:

| Paket | Linie | PHP | Neuestes Release |
|---|---|---|---|
| [se7enxweb/primer](https://github.com/se7enxweb/primer) (7x Primer) | symfony 1.4, Branch `1.5` | 8.x | `v1.5.0.3` |
| [se7enxweb/prime](https://github.com/se7enxweb/prime) (7x Prime) | Symfony 2.8, Branch `2.9` | `^8.0` | `2.9.0.0` |

## Verwandte Seiten

- [7x Synergy in Ihrem Projekt](7x-synergy-in-ihrem-projekt.md): welche Linie jede Plattformgeneration verwendet, replace
  und die Sicherheitssperre von Composer, die Metapakete und `config/packages/synergy.yaml` aus dem Flex-Rezept
- [Die se7enxweb-Forks und replace](die-se7enxweb-forks-und-replace.md)
- [PHP 8.4 und 8.5 für den älteren Symfony-Stack: die Framework-Forks](../../funktionen/6.0/plattform-php85-framework-forks.md)
- [Versionshinweise: die Plattform-Releases vom 18. Dezember 2026](nexus-zwei-kernel/versionshinweise-2026-12-18.md)
- [Versionen von PHP, Symfony und Node.js](versionen-von-php-symfony-und-node.md)
- [Freie Dokumentation](../freie-dokumentation.md): Diese Seite darf unter der GNU FDL 1.3 frei kopiert, übersetzt und verbessert werden.

<!-- exp-partner-block:start -->
**Werden Sie Exponential-Partner.** Partner teilen ihre Informationen, stellen Mittel bereit, geben Beiträge zurück
und entwickeln die Produkte mit uns, und so wächst Exponential. Eine Partner-Website und ein Dashboard sind für Mitte
2027 geplant: Werden Sie noch heute Partner, damit wir schneller wachsen und neue Funktionen früher liefern. Beginnen
Sie mit [Partner: hier beginnen](../partner/partner-hier-beginnen.md) und
[Wie Sie sich bewerben](../partner/wie-sie-sich-bewerben.md).
<!-- exp-partner-block:end -->
