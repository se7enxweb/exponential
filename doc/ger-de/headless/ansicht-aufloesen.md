# Ansicht auflösen: was das Design für eine Adresse darstellt

**Worum es geht.** Der Bereich `view` ([Funktionsbereiche](funktionsbereiche.md)) sagt einem Frontend, was das
Design der Site mit einer Adresse tut: welchen Knoten es zeigt, in welchem Ansichtsmodus, welches Template-Override
aus `override.ini` `content/view` dafür wählt und welche View-Parameter die Adresse trägt. Ein Frontend, das ein
Design nachbaut (etwa eine React- oder Node-Kopie des Designs `media`), fragt es für jede Anfrage und stellt die
Komponente dar, die für dieses Override steht. So folgt es denselben Regeln wie das PHP-Design, ohne `override.ini`
selbst zu lesen.

| Operation | REST | GraphQL | Wer | Was |
|---|---|---|---|---|
| `view.resolve` | `GET /api/content/v1/view/resolve?path=&nodeId=&viewMode=&query=` | `viewResolve` | alle | Routing wie `seo.resolve` (content, redirect, module, forbidden, notFound); für Inhalte der Knoten, der Ansichtsmodus, das Override und die Template-Datei, die View-Parameter |

**Standardmäßig aus.** Pro Siteaccess einschalten:

```ini
# settings/override/rest.ini.append.php oder settings/siteaccess/<name>/rest.ini.append.php
[ApiOperationSettings]
EnabledSetList[]=view
```

Danach den INI-Cache und die GraphQL-Caches leeren (`php bin/php/ezcache.php --clear-tag=ini --allow-root-user`,
`--clear-id=graphql`). Die Content-API muss eingeschaltet sein (`rest.ini [ContentApiSettings] Enabled`).

## Welcher Siteaccess antwortet

Die Antwort entsteht in dem Siteaccess, in dem die Anfrage läuft, wie bei jeder Anfrage des Vertrags: dem, zu dem
Host oder Pfad passen, oder dem, den der Header `X-Siteaccess` nennt. Dessen URL-Aliase, dessen `override.ini`, dessen
Designliste (`[DesignSettings]` SiteDesign, AdditionalSiteDesignList, StandardDesign und die Design-Erweiterungen)
und dessen `ShowHiddenNodes` entscheiden, nie die eines anderen Siteaccess. `siteaccess` in der Antwort nennt ihn.

```bash
curl -s -H 'X-Siteaccess: media' 'https://www.example.com/api/content/v1/view/resolve?path=/Fit-Healthy/(offset)/10'
```

## Die Antwort

| Feld | Bedeutung |
|---|---|
| `path` | die angefragte Adresse, normalisiert, **ohne** View-Parameter (bei `nodeId`: die Adresse des Knotens) |
| `kind`, `status`, `location` | wie bei `seo.resolve`: `content` 200, `redirect` 301/302/303/307/308 mit Ziel, `module` 200, `forbidden` 403, `notFound` 404 |
| `kernelError` | der Kernel-Fehler, den die Site für die Adresse zeigt, damit ein Frontend dieselbe Fehlerseite zeichnen kann: `1` Zugriff verweigert (`forbidden`), `3` nicht verfügbar (kein solcher Knoten), `20` Modul nicht gefunden (nichts unter der Adresse; die Seite der Site nennt den ersten Teil der Adresse); `null` für Inhalte, Weiterleitungen, Module sowie verborgene Knoten und Knoten einer Klasse, die der Vertrag nicht zeigt |
| `siteaccess` | der Siteaccess, in dem die Antwort entstand |
| `node` | nur bei Inhalten: Knoten-ID, Inhalts-ID, Remote-ID, Name, Klasse, Elternknoten, Tiefe, `urlAlias` (im Siteaccess), Sprache, Hauptknoten, letzte Änderung (ISO 8601) |
| `viewMode` | `full`, außer `viewMode=` verlangt einen anderen (`line`, `embed` ...); eine Systemadresse `content/view/line/12` nennt ihren eigenen |
| `override` | nur bei Inhalten: der Block aus `override.ini`, den `content/view` für `node/view/<viewMode>.tpl` wählt (`block` ist der Blockname), seine `MatchFile`, die gefundene Datei und das Design, in dem sie liegt, seine `Match[]`-Bedingungen; `null`, wenn das Template selbst verwendet wird |
| `template` | nur bei Inhalten: die Datei, die `content/view` darstellt (`overridden` sagt, ob es das Override ist); `file` ist `null`, wenn kein Design das Template hat |
| `viewParameters` | die View-Parameter der Adresse, `/(offset)/10/(tag)/news` als `{"offset":10,"tag":"news"}` |

Dateipfade sind relativ zum Wurzelverzeichnis der Installation. Eine Weiterleitung auf eine Adresse der Site behält
die View-Parameter, wie der Web-Kernel es bei einem verschobenen Alias tut.

## Wie das Override gefunden wird

Nichts wird geraten: die Operation verwendet den Code des Kernels.

1. Die Design-Schlüssel des Knotens sind die, die `content/view` seinen Templates gibt
   (`eZNodeviewfunctions::nodeViewKeys()`), dazu `layout` (leer).
2. Die Overrides von `node/view/<viewMode>.tpl` kommen aus `eZTemplateDesignResource::overrideArray()` des
   Siteaccess (seine `override.ini` in `Priority`-Reihenfolge und seine Designs).
3. `eZTemplateDesignResource::matchingOverride()` wählt die Regel, dieselbe Funktion, die die Template-Engine beim
   Laden verwendet: die erste Regel, deren `Match[]`-Bedingungen alle zutreffen (`url_alias` als Präfix, also
   Teilbaum; ein Listenschlüssel wie `state` oder `class_group` enthält den Wert), sonst die letzte Regel ohne
   Bedingungen, sonst keine.

## Berechtigungen

| Operation | Richtlinie | Öffentliche Anfrage |
|---|---|---|
| `view.resolve` | öffentlich; Inhalte nach `content/read`, den Klassen, die der Vertrag zeigt, und `ShowHiddenNodes` des Siteaccess | ja |

Ein Knoten, den der Anfragende nicht lesen darf, ergibt `kind: forbidden`, `status: 403`, ohne Knoten, wie die Site
selbst antwortet (403 mit ihrer Anmeldeseite): die Antwort sagt nur, dass die Adresse ein anderes Konto braucht, was
die 403-Seite der Site ebenso sagt. Ein Knoten, dessen Klasse der Vertrag nicht zeigt oder der verborgen ist, wo der
Siteaccess verborgene Knoten nicht zeigt, ergibt `kind: notFound`, `status: 404`, ohne Knoten.

## Fehler

| HTTP | `code` | Wann |
|---|---|---|
| 422 | `invalid` | weder `path` noch `nodeId`; ein Ansichtsmodus, der nicht `[a-z][a-z0-9_]*` ist |
| 404 | `not_found` | der Bereich ist aus |

## Tests

`tests/tests/kernel/classes/api/expApiViewOperationsTest.php`.

## Verwandte Seiten

- [SEO und Routing](seo-und-routing.md)
- [Funktionsbereiche](funktionsbereiche.md)
