# Emissionsbilanz (`emissions_summary`)

Die Treibhausgasemissionen einer Organisation oder eines Produkts nach Scope, mit Summe und Jahr.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `cloud-arrow-down` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=emissions_summary` einschalten |
| Inline | nein (Block) |
| Inhalt | Absätze, Listen, Tabellen und Block-Tags |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `title` | Titel | Text | –200 |
| `year` | Jahr | Zahl | 1900–2200 |
| `scope1` | Scope 1 (direkt) | Zahl | 0– |
| `scope2` | Scope 2 (Energie) | Zahl | 0– |
| `scope3` | Scope 3 (Wertschöpfungskette) | Zahl | 0– |
| `target` | Ziel | Text | –200 |
| `standard` | Standard | Text | –100 |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="emissions_summary" custom:standard="GHG Protocol"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/emissions_summary.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
