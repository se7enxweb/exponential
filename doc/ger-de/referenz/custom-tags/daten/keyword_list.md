# Schlagwortverzeichnis (`keyword_list`)

Listet die in Inhalten verwendeten Schlagwörter aus dem Schlagwortfeld, jedes mit den Inhalten verlinkt, die es tragen.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `tags` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=keyword_list` einschalten |
| Inline | nein (Block) |
| Inhalt | nichts (das Tag ist leer) |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `title` | Titel | Text | –200 |
| `node` | Unter | Knoten |  |
| `letter` | Beginnend mit | Text | –1 |
| `limit` | Anzahl der Einträge | Zahl | Vorgabe `30`; 1–200 |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="keyword_list"></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/keyword_list.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
