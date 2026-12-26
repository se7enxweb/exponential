# Sehenswürdigkeit (`tourist_attraction`)

Ein Ausflugsziel mit Adresse, Öffnungszeiten, Eintritt, Barrierefreiheit und Website, als schema.org-TouristAttraction ausgezeichnet.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `geo-alt` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=tourist_attraction` einschalten |
| Inline | nein (Block) |
| Inhalt | Absätze, Listen, Tabellen und Block-Tags |
| schema.org | `TouristAttraction` (JSON-LD) |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `title` | Titel | Text | Pflicht; –200 |
| `address` | Adresse | Text | –300 |
| `hours` | Öffnungszeiten | Text | –200 |
| `admission` | Eintritt | Text | –100 |
| `accessible` | Rollstuhlgerecht | Ja/Nein | Vorgabe `false` |
| `url` | Website | Adresse (URL) |  |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="tourist_attraction" custom:title="Example"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/tourist_attraction.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
