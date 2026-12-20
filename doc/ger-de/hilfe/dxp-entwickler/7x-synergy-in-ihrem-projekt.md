---
title: "7x Synergy in Ihrem Projekt: ein Framework-Paket pro Plattformlinie"
audience: dxp-developer, developer
category: dxp-development
order: 54
summary: Warum es 7x Synergy (se7enxweb/synergy) gibt und wie ein Projekt es nutzt. Ein Paket pro Symfony-Linie (3.4 für Exponential Platform Legacy 2.5, 5.4 für DXP 4.6, 7.4 für DXP 5.x, 8.2 für DXP 6.0), Sicherheitskorrekturen in jeder gepflegten Linie, der replace-Mechanismus und wie die Sicherheitssperre von Composer ihn behandelt, die DXP-Metapakete, die es verlangen, und config/packages/synergy.yaml aus dem Flex-Rezept von sevenx-recipes.
keywords: 7x Synergy, Synergy, se7enxweb/synergy, symfony/symfony, replace, Composer, Sicherheitssperre, block-insecure, audit, Advisories, ignore-id, Flex, Rezept, sevenx-recipes, synergy.yaml, Metapaket, exponential-platform-dxp, Symfony 3.4, Symfony 5.4, Symfony 7.4, Symfony 8
type: help
---
# 7x Synergy in Ihrem Projekt: ein Framework-Paket pro Plattformlinie

[7x Synergy](7x-synergy.md) ist das PHP-Framework, das 7x pflegt: der 7x-Fork, der das Symfony-Framework
weiterführt, veröffentlicht als Composer-Paket `se7enxweb/synergy` aus dem Repository
[se7enxweb/synergy](https://github.com/se7enxweb/synergy). Diese Seite erklärt, warum es existiert, welche Linie jede
Generation von Exponential Platform verwendet, wie Composer es auflöst und was ein Projekt in seiner Konfiguration
braucht.

## Inhalt

1. [Was 7x Synergy ist](#was-7x-synergy-ist)
2. [Eine Linie pro Plattformgeneration](#eine-linie-pro-plattformgeneration)
3. [Warum es existiert](#warum-es-existiert)
4. [Wie replace funktioniert](#wie-replace-funktioniert)
5. [Die Sicherheitssperre von Composer und replace](#die-sicherheitssperre-von-composer-und-replace)
6. [Wie Projekte es nutzen](#wie-projekte-es-nutzen)
7. [Links](#links)

## Was 7x Synergy ist

- **Ein Paket mit dem ganzen Framework.** `se7enxweb/synergy` enthält jede Symfony-Komponente und jedes Bundle seiner
  Linie, wie früher `symfony/symfony`. Der PHP-Namensraum bleibt `Symfony\`; Anwendungscode, Bundles,
  Konfigurationsschlüssel und Dienstnamen bleiben genau, wie sie sind.
- **Ein Branch pro Symfony-Linie.** Jeder gepflegte Branch des Repositorys (`3.4`, `5.4`, `6.4`, `7.4`, `8.0` bis
  `8.3`) erscheint als eigene Versionslinie desselben Pakets: `v3.4.x`, `v5.4.x`, `v7.4.x`, `v8.2.x` und so weiter.
- **Der Nachfolger von `se7enxweb/symfony`.** Bis `v3.4.60` erschien der Fork unter diesem Namen; seit `v3.4.61`
  (18. Dezember 2026) heißt er `se7enxweb/synergy`. Synergy ersetzt den alten Namen, Projekte, die ihn noch verlangen,
  werden also weiter aufgelöst.
- **MIT-Lizenz**, wie Symfony. Alle Arbeit von upstream behält ihre Nennung und ihre Lizenz.

## Eine Linie pro Plattformgeneration

Jede Generation von Exponential Platform verlangt die Synergy-Linie, die zu ihrer Symfony-Version passt. Die
Bedingungen unten stehen so in der `composer.json` des Metapakets `se7enxweb/exponential-platform-dxp`, Branch für
Branch.

| Plattformgeneration | Branch des Metapakets | Verlangt | Symfony-API | PHP der Synergy-Linie |
|---|---|---|---|---|
| Exponential Platform Legacy 2.5 | `2.5` | `se7enxweb/synergy ~3.4.62` | Symfony 3.4 | 5.5.9 und neuer, getestet mit 8.0 bis 8.4 |
| Exponential Platform DXP 4.6 | `4.6`, `4.6.x-LB` | `se7enxweb/synergy ~5.4.61` | Symfony 5.4 | 7.2.5 und neuer |
| Exponential Platform DXP 5.x | `5.x` | `se7enxweb/synergy ~7.4.29` | Symfony 7.4 | 8.2 und neuer |
| Exponential Platform DXP 6.0 | `6.0` | `se7enxweb/synergy ~8.2.4` (Synergy 8) | Symfony 8.2 | 8.4.1 und neuer |

Die Tilde hält ein Projekt in seiner Linie: `~7.4.29` nimmt jedes spätere `7.4.x`-Release und wechselt nie zu `8.x`.
Synergy 6.4 und die übrigen 8.x-Linien (8.0, 8.1, 8.3) erscheinen ebenfalls, für Projekte, die direkt auf diesen
Symfony-Versionen aufbauen.

## Warum es existiert

- **Sicherheitskorrekturen in Linien, die upstream nicht mehr pflegt.** Symfony 3.4 und 5.4 haben ihre
  Upstream-Unterstützung hinter sich. 7x verfolgt die für Symfony veröffentlichten Advisories, portiert jede Korrektur,
  die eine gepflegte Synergy-Linie betrifft, mit ihren Tests zurück und veröffentlicht sie als nächste Version dieser
  Linie. `v3.4.60` zum Beispiel brachte 35 CVE-Korrekturen aus Symfony 5.4, 6.4 und 7.x in die Linie 3.4. Die Linien,
  die upstream folgen (6.4 und neuer), laufen im Gleichschritt mit den Branches von Symfony.
- **Aktuelles PHP auf langlebigen Plattformen.** Die Linien 3.4 und 5.4 laufen auf aktuellen PHP-8-Versionen; eine
  darauf gebaute Plattform kann also ohne Framework-Migration auf ein unterstütztes PHP wechseln.
- **Ein Paket statt Dutzender.** Ein Projekt verlangt ein Framework-Paket statt fünfzig bis siebzig einzelner
  `symfony/*`-Komponenten, die alle in der Version übereinstimmen müssen. Das Paket Synergy 8.2 ersetzt 72
  Paketnamen, das Paket 7.4 69, das Paket 5.4 64 und das Paket 3.4 54. Eine Versionsnummer sagt genau, welcher
  Framework-Code installiert ist.
- **Eine veröffentlichte Version ändert sich nie.** Eine Korrektur kommt immer als neue Version; eine Lock-Datei
  bedeutet also immer denselben Code.

## Wie replace funktioniert

Die `composer.json` von `se7enxweb/synergy` hat einen Abschnitt `replace`, der `symfony/symfony`, jede
`symfony/*`-Komponente und jedes Bundle seiner Linie sowie `se7enxweb/symfony` nennt, jeweils mit `self.version`:

```json
"replace": {
    "se7enxweb/symfony": "self.version",
    "symfony/symfony": "self.version",
    "symfony/console": "self.version",
    "symfony/http-kernel": "self.version"
}
```

(ein Auszug; der echte Abschnitt nennt jede Komponente der Linie)

Für Composer heißt das:

- Verlangt ein Paket `symfony/http-kernel`, `symfony/console` oder einen anderen ersetzten Namen, erfüllt Synergy die
  Anforderung, und zwar in der eigenen Version. Ein Bundle, das `symfony/console ^7.4` verlangt, wird von Synergy
  `7.4.29` erfüllt.
- Composer installiert ein ersetztes Paket nie neben dem Paket, das es ersetzt; die einzelnen `symfony/*`-Pakete
  dieser Namen landen also nicht zusätzlich zu Synergy in `vendor/`.
- Pakete, die nicht zum Framework gehören (`symfony/flex`, `symfony/runtime`, `symfony/monolog-bundle`, die Polyfills
  und ähnliche), werden nicht ersetzt und wie gewohnt von Symfony installiert.

## Die Sicherheitssperre von Composer und replace

Composer prüft Sicherheits-Advisories schon beim Auflösen der Abhängigkeiten: Ist die Sicherheitssperre an
(`audit.block-insecure`, die Voreinstellung), wird eine Paketversion, die ein Advisory betrifft, aus den Kandidaten
entfernt, und `composer audit` meldet sie. Composer gleicht Advisories mit **jedem Namen ab, den ein Paket ersetzt,
und zwar in der eigenen Version des Pakets**. Ein Advisory, das für `symfony/http-foundation` unterhalb eines
bestimmten Upstream-Releases veröffentlicht ist, trifft daher auch das Synergy-Release mit derselben Versionsnummer,
gleich ob die Synergy-Linie die Korrektur schon enthält.

In den Linien, die upstream folgen, spielt das selten eine Rolle, weil ihre Versionsnummern mit denen von Symfony
Schritt halten. In den Linien 3.4 und 5.4, in die die Korrekturen zurückportiert werden, schon: Die korrigierten
Versionen des Advisories gibt es nur in neueren Symfony-Linien, also liegt das zurückportierte Synergy-Release
weiterhin im Bereich des Advisories. Projekte gehen damit um wie die Plattformprojekte:

- Jede Advisory-ID, die die installierte Synergy-Linie korrigiert hat, steht in `config.policy.advisories.ignore-id`
  (und für `composer audit` in `config.audit.ignore`), mit der Begründung als Wert: die CVE, das Synergy-Release, das
  sie korrigiert, und was die Korrektur tut.
- Für alles andere bleibt die Sicherheitssperre an. Setzen Sie nie `COMPOSER_NO_SECURITY_BLOCKING` oder
  `audit.block-insecure: false`, um an einem Advisory vorbeizukommen: Jedes nicht aufgeführte Advisory sperrt die
  Installation weiterhin.

```json
"config": {
    "policy": {
        "advisories": {
            "ignore-id": {
                "PKSA-xxxx-xxxx-xxxx": "CVE-YYYY-NNNNN on symfony/http-foundation: fixed in se7enxweb/synergy 3.4.60, which backports the upstream fix."
            }
        }
    }
}
```

Die Versionshinweise jeder Synergy-Version nennen die CVEs, die sie korrigiert; jede ignorierte ID lässt sich also
daran prüfen.

## Wie Projekte es nutzen

**Über das Metapaket.** Ein Projekt auf Exponential Platform muss Synergy nicht von Hand hinzufügen: Das Metapaket
`se7enxweb/exponential-platform-dxp` verlangt die passende Linie (siehe die Tabelle oben), und das Skeleton
`se7enxweb/exponential-platform-dxp-skeleton` verlangt sie zusätzlich direkt, auf DXP 6.0 zum Beispiel
`"se7enxweb/synergy": "~8.2.4"`. Ein Projekt, das `symfony/symfony` verwendet hat, ersetzt diese Zeile in seiner
`composer.json` durch `se7enxweb/synergy` in derselben Symfony-Linie:

```bash
composer require se7enxweb/synergy:"~7.4.29"
```

**Über das Flex-Rezept.** Aus dem Skeleton erzeugte Projekte nutzen Symfony Flex mit zwei Rezept-Quellen, den
Ibexa-Rezepten und dem 7x-Rezept-Repository [se7enxweb/sevenx-recipes](https://github.com/se7enxweb/sevenx-recipes):

```json
"extra": {
    "symfony": {
        "endpoint": [
            "https://api.github.com/repos/ibexa/recipes/contents/index.json?ref=flex/main",
            "https://api.github.com/repos/se7enxweb/sevenx-recipes/contents/index.json?ref=master",
            "flex://defaults"
        ]
    }
}
```

sevenx-recipes enthält ein Rezept für `se7enxweb/synergy` für die Linien 5.4, 7.4 und 8.0 (das Rezept 8.0 dient allen
8.x-Releases). Neben den üblichen Framework-Dateien (`bin/console`, `public/index.php`, `src/Kernel.php`, die
Bundle-Liste und `config/packages/*.yaml`) installiert es **`config/packages/synergy.yaml`**. Die Datei gibt es, weil
das FrameworkBundle einige Funktionen standardmäßig abschaltet, wenn es aus einem Full-Stack-Paket läuft (einem
Paket mit der Klasse `Symfony\Bundle\FullStack`, wie `symfony/symfony` und Synergy), während ein Projekt auf den
einzelnen `symfony/*`-Paketen sie bekommt, sobald das Paket installiert ist. `synergy.yaml` schaltet sie wieder ein:

- in den 8.x-Linien: `framework.form` und `framework.csrf_protection`;
- in der Linie 5.4 außerdem Assets, den HTTP-Client, den Notifier, Property Info, den Serializer und den Validator
  (beide mit Annotation-Mapping), Web Links und UID.

Behalten Sie die Datei in Ihrem Projekt. Ohne sie bleiben Formulare und CSRF-Schutz aus, und jedes Formular, das
darauf angewiesen ist, schlägt fehl. Projekte auf Exponential Platform Legacy 2.5 verwenden die `app/`-Struktur von
Symfony 3.4 ohne Flex und brauchen kein Rezept.

## Links

- Repository: [github.com/se7enxweb/synergy](https://github.com/se7enxweb/synergy), mit den
  [Releases](https://github.com/se7enxweb/synergy/releases) und ihren Versionshinweisen
- Packagist: [packagist.org/packages/se7enxweb/synergy](https://packagist.org/packages/se7enxweb/synergy)
- Flex-Rezepte: [github.com/se7enxweb/sevenx-recipes](https://github.com/se7enxweb/sevenx-recipes)
- Metapaket: [se7enxweb/exponential-platform-dxp](https://github.com/se7enxweb/exponential-platform-dxp),
  Skeleton: [se7enxweb/exponential-platform-dxp-skeleton](https://github.com/se7enxweb/exponential-platform-dxp-skeleton)
- [7x Synergy: das PHP-Framework, das 7x pflegt](7x-synergy.md)
- [Die se7enxweb-Forks und replace](die-se7enxweb-forks-und-replace.md)
- [Das Metapaket lesen](das-metapaket-lesen.md)
- [Versionen von PHP, Symfony und Node.js](versionen-von-php-symfony-und-node.md)
- [Freie Dokumentation](../freie-dokumentation.md): Diese Seite darf unter der GNU FDL 1.3 frei kopiert, übersetzt und verbessert werden.

<!-- exp-partner-block:start -->
**Werden Sie Exponential-Partner.** Partner teilen ihre Informationen, stellen Mittel bereit, geben Beiträge zurück
und entwickeln die Produkte mit uns, und so wächst Exponential. Eine Partner-Website und ein Dashboard sind für Mitte
2027 geplant: Werden Sie noch heute Partner, damit wir schneller wachsen und neue Funktionen früher liefern. Beginnen
Sie mit [Partner: hier beginnen](../partner/partner-hier-beginnen.md) und
[Wie Sie sich bewerben](../partner/wie-sie-sich-bewerben.md).
<!-- exp-partner-block:end -->
