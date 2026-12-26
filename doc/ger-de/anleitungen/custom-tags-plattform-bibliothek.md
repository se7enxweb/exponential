# Custom Tags auf Exponential Platform: die Plattform-Bibliothek und die Kernel-Bibliothek

Exponential Platform (DXP, Platform Legacy und Nexus, von 2.5 bis v6) hat eine eigene Custom-Tag-Bibliothek: das
Bundle [`se7enxweb/exponential-platform-custom-tags-bundle`](https://github.com/se7enxweb/exponential-platform-custom-tags-bundle)
mit eigenen Definitionen (Bibliotheks-YAML), Twig-Templates, Online-Editor-Konfiguration und XLIFF-Übersetzungen. Die
Bibliothek des Kernels (`content.ini`, der klassische Online-Editor und der admin4-Editor) beschreibt die
[Entwickleranleitung](custom-tags-entwickler.md).

Keine der beiden Bibliotheken liest zur Laufzeit die Konfiguration der anderen. Sie teilen Tag-IDs, Attributnamen,
Attributtypen und das Wurzel-Markup (`class="exp-tag exp-tag-<id>" data-exp-tag="<id>"`), sodass von ezxmltext in
Platform-Rich-Text konvertierte Inhalte auf beiden Seiten gleich aussehen. Drei Befehle halten sie im Gleichschritt.

## Das Manifest: `exp:customtag:export`

```bash
./console exp:customtag:export --output=manifest.json
./console exp:customtag:export --output=share/customtags/manifest.json
./console exp:customtag:export --check=share/customtags/manifest.json
```

schreibt jeden Bibliothekstag des Siteaccess als ein JSON-Dokument (Schema `exponential-custom-tags-manifest/1`):

| Schlüssel pro Tag | Aus `content.ini` |
| --- | --- |
| `id`, `label`, `description`, `family`, `since`, `icon` | Abschnittsname, `Label`, `Description`, `Family`, `Since`, `Icon` |
| `inline` | `IsInline[<tag>]` |
| `in_default_set` | `InDefaultSet` |
| `aliases`, `attribute_aliases` | `Aliases[]`, `AttributeAliases[]` |
| `attributes` | `CustomAttributes[]` mit `AttributeType`, `AttributeRequired`, `AttributeDefault`, `AttributeMin`, `AttributeMax`, `AttributeOptions`, `AttributePattern`, `AttributeSchemes`, `AttributeLabel` |
| `contains`, `allowed_children` | `Contains`, `AllowedChildren[]` |
| `trusted`, `interactive`, `consent`, `schema_type`, `javascript`, `outputs` | `Trusted`, `Interactive`, `Consent`, `SchemaType`, `JavaScript[]`, `Outputs[]` |

`--labels` ergänzt die übersetzten Beschriftungen jeder Sprache, die sie hat: zuerst aus dem Custom-Tag-Katalog
`share/translations-customtags/<locale>/translation.ts`, ersatzweise aus `share/translations/<locale>/translation.ts`
(Kontext `content/customtags`; nur fertige Übersetzungen; Optionsbeschriftungen aus `AttributeOptionLabel[]`). Das Dokument hat keinen Zeitstempel: Dieselbe
Bibliothek ergibt immer dieselben Bytes. `share/customtags/manifest.json` ist das Manifest der mitgelieferten
Bibliothek, ohne Beschriftungen (sie stehen in den Katalogen, und die aller Sprachen ergäben viele Megabyte); die Tests des Kernels schlagen fehl, wenn es veraltet ist (`--check` meldet dasselbe auf der Konsole).

## Entwürfe auf der Plattform-Seite

In einem Platform-Projekt oder im Repository des Bundles:

```bash
bin/console exponential:custom-tags:draft --manifest=manifest.json --output=var/custom-tags-drafts
```

schlägt Bibliotheks-YAML, ein Twig-Template und XLIFF-Beschriftungen für jeden Kernel-Tag vor, den die
Plattform-Bibliothek noch nicht hat. Die Plattform-Bibliothek besitzt ihre Definitionen: Ein Mensch prüft die Entwürfe
und übernimmt sie. Vertrauenswürdige Tags (rohes HTML) werden nie entworfen; Platform-Rich-Text bietet kein rohes HTML.

## Parität: `exp:customtag:parity`

```bash
bin/console exponential:custom-tags:list --json > platform-library.json        # im Platform-Projekt
./console exp:customtag:parity --against=platform-library.json                 # in Exponential
./console exp:customtag:parity --against=platform-library.json --exceptions=parity-exceptions.yaml
```

vergleicht beide Bibliotheken nach den Regeln, die auch `exponential:custom-tags:parity` des Bundles anwendet:
dieselben Tag-IDs und Aliase, dasselbe inline, dieselben Attributnamen, verträgliche Typen (`text` und `textarea`
gelten als gleich), dieselben Optionen und Pflichtangaben. Jeder Tag ist PASS, FAIL oder SKIP (eine begründete
Ausnahme); der Exit-Code ist 1, wenn ein Tag abweicht. Die CI des Bundles prüft ihre Seite gegen
`share/customtags/manifest.json` dieses Repositorys.

## Wie die Typen auf der Plattform gespeichert werden

| Kernel-Typ | Platform-Rich-Text-Typ |
| --- | --- |
| `text`, `textarea`, `date`, `html` | string |
| `number`, `node`, `image` | number |
| `boolean` | boolean |
| `select`, `color` | choice |
| `url` | link (`eznode://N` wird beim Konvertieren zu `ezlocation://N`) |

Die Plattform-Bibliothek prüft Minimum, Maximum, Muster, URL-Schemata, Optionen, Datumswerte und Verschachtelung
selbst, wie der Kernel.

## Veröffentlichungen

Jede Version einer Plattformlinie erscheint vor der Kernel-Version, die diese Bibliothek bringt (6.0.15), und keine
verlangt diese Kernel-Version: Platform Legacy und Nexus behalten eine Kernel-Bedingung, die sie bereits erlaubt, und
die Plattform-Bibliothek funktioniert ohne sie. Ist 6.0.15 in einem Platform-Legacy- oder Nexus-Projekt installiert,
laufen beide Bibliotheken nebeneinander: die des Kernels in der Exponential-Administration, die Plattform-Bibliothek
in der Symfony-Administration.

## Siehe auch

- [Custom Tags: die Entwickleranleitung](custom-tags-entwickler.md)
- [Referenz der Custom-Tag-Definition](../referenz/custom-tag-definition.md)
- [Die Custom-Tag-Bibliothek](../funktionen/6.0/custom-tag-bibliothek.md)
