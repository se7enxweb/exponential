# Kunstwerk (`artwork_info`)

Die Beschriftung eines Kunstwerks: Künstler, Jahr, Technik, Maße, Sammlung und Inventarnummer, als schema.org-VisualArtwork.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `palette` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=artwork_info` einschalten |
| Inline | nein (Block) |
| Inhalt | Absätze, Listen, Tabellen und Block-Tags |
| schema.org | `VisualArtwork` (JSON-LD) |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `title` | Titel | Text | Pflicht; –200 |
| `artist` | Künstler | Text | Pflicht; –200 |
| `date` | Datierung | Text | –60 |
| `medium` | Technik | Text | –100 |
| `dimensions` | Maße | Text | –100 |
| `collection` | Sammlung | Text | –200 |
| `inventory` | Inventarnummer | Text | –60 |
| `credit` | Provenienzangabe | Text | –300 |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="artwork_info" custom:title="Example" custom:artist="Example" custom:date="c. 1665" custom:medium="Oil on canvas" custom:dimensions="44.5 × 39 cm"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/artwork_info.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
