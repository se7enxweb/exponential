# Gen (`gene_info`)

Die Eckdaten eines Gens: Symbol, voller Name, Organismus, Lage auf dem Chromosom und das codierte Protein, als schema.org-Gene.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `diagram-2` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=gene_info` einschalten |
| Inline | nein (Block) |
| Inhalt | Absätze, Listen, Tabellen und Block-Tags |
| schema.org | `Gene` (Microdata) |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `symbol` | Symbol | Text | Pflicht; –20 |
| `title` | Voller Name | Text | –200 |
| `organism` | Organismus | Text | –100 |
| `location` | Lage | Text | –40 |
| `protein` | Codiert | Text | –200 |
| `identifier` | Datenbankkennung | Text | –40 |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="gene_info" custom:symbol="BRCA1" custom:location="17q21.31"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/gene_info.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
