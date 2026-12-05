# Sprachen (i18n)

**Worum es geht.** Der Bereich `i18n` ([Funktionsbereiche](funktionsbereiche.md)) sagt Frontends und Übersetzern, in
welchen Sprachen Inhalte vorliegen, über den API-Vertrag: die Fallback-Reihenfolge eines Siteaccess (für eine
Sprachauswahl und `hreflang`), die Übersetzungen eines Inhalts (vorhanden, veraltet, fehlend) und wie viel eines
Teilbaums übersetzt ist.

| Operation | REST | GraphQL | Wer | Was |
|---|---|---|---|---|
| `i18n.languages` | `GET /api/content/v1/i18n/languages` | `i18nLanguages` | alle | `fallback` (SiteLanguageList[] in Reihenfolge), `showUntranslated`, alle Inhaltssprachen |
| `i18n.status` | `GET /api/content/v1/i18n/status/{contentId}` | `i18nStatus` | wer den Inhalt lesen darf | Hauptsprache, Übersetzungen mit letzter Bearbeitung und `outdated`, fehlende Sprachen des Siteaccess (`missing`) |
| `i18n.coverage` | `GET /api/content/v1/i18n/coverage[?subtree=2&all=true]` | `i18nCoverage` | `content/translations`, nie öffentlich | veröffentlichte Inhalte im Teilbaum, übersetzt pro Sprache, Prozent |

**Standardmäßig aus.** Pro Siteaccess einschalten:

```ini
# settings/override/rest.ini.append.php
[ApiOperationSettings]
EnabledSetList[]=i18n
```

## Beispiele

```bash
curl -s https://www.example.com/api/content/v1/i18n/status/99
```

```graphql
{ i18nCoverage(subtree: 2, all: true) { total languages { locale translated percent } } }
```

- **fallback** ist `site.ini [RegionalSettings] SiteLanguageList[]`: die erste ist die Sprache des Siteaccess, die
  übrigen die Reihenfolge, in der eine fehlende Übersetzung ersetzt wird. Mit `showUntranslated`
  (`ShowUntranslatedObjects=enabled`) werden Inhalte in keiner davon in ihrer eigenen Hauptsprache gezeigt.
- **outdated**: die Hauptsprache wurde nach der letzten Bearbeitung der Übersetzung bearbeitet (eine veröffentlichte
  oder archivierte Version in ihr). Eine Übersetzung ohne bekannte Bearbeitung gilt als veraltet, sobald die
  Hauptsprache eine hat.
- **missing**: Sprachen des Siteaccess ohne Übersetzung des Inhalts. Inhalte mit `alwaysAvailable` werden dort in
  ihrer Hauptsprache gezeigt.
- **coverage** zählt veröffentlichte Inhalte unter dem Knoten (Standard 2, die Inhaltswurzel), deren Sprachmaske die
  Sprache enthält; `all=true` umfasst alle Inhaltssprachen. Da jeder Inhalt des Teilbaums gezählt wird, braucht es
  `content/translations` und ist nie öffentlich.

## Berechtigungen

| Operation | Richtlinie | Öffentliche Anfrage |
|---|---|---|
| `i18n.languages` | öffentlich | ja |
| `i18n.status` | öffentlich; 404, außer der Anfragende darf den Inhalt lesen und der Vertrag zeigt seine Klasse | ja |
| `i18n.coverage` | `content/translations`; der Knoten muss lesbar sein | nie (intern) |

## Fehler

| HTTP | `code` | Wann |
|---|---|---|
| 401 / 403 | `unauthorized` / `forbidden` | `coverage` ohne `content/translations` |
| 404 | `not_found` | kein solcher Inhalt oder Knoten für den Anfragenden, oder der Bereich ist aus |

## Maschinelle Übersetzung in einen Entwurf

Eine maschinelle Übersetzung anzufordern ist der Bereich `translation` von Exponential Intelligence (expai 0.0.1.26 und
später), nicht dieser, weil sie über den Übersetzungsabgleich von expai läuft: `translation.status` (die Übersetzungen
einer Seite mit Zustand, Dienst und Job), `translation.request` (eine Sprache in einen Entwurf einreihen; antwortet mit
der Job-ID, verfolgt mit `jobs.get`) und `translation.skip`, mit den Ereignissen `translation.requested` und
`translation.ready`. Siehe `doc/translation-api.ger-DE.md` der Erweiterung.

## Tests

`tests/tests/kernel/classes/api/expApiI18nOperationsTest.php`: Deskriptoren, Coverage nur mit
`content/translations` und nie öffentlich, veraltete und fehlende Übersetzungen, Prozentwerte.

## Verwandte Seiten

- [Funktionsbereiche: Operationen auf dem Vertrag](funktionsbereiche.md)
