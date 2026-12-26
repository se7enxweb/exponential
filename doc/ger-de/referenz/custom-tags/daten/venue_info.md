# Veranstaltungsort (`venue_info`)

Die Eckdaten eines Veranstaltungsorts: Adresse, Kapazität, Räume, Parken, Anreise mit öffentlichen Verkehrsmitteln und Barrierefreiheit, als schema.org-EventVenue.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `building` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=venue_info` einschalten |
| Inline | nein (Block) |
| Inhalt | Absätze, Listen, Tabellen und Block-Tags |
| schema.org | `EventVenue` (JSON-LD) |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `title` | Titel | Text | Pflicht; –200 |
| `address` | Adresse | Text | –300 |
| `capacity` | Kapazität | Zahl | 0– |
| `rooms` | Räume | Zahl | 0– |
| `parking` | Parken | Text | –200 |
| `transit` | Öffentliche Verkehrsmittel | Text | –300 |
| `step_free` | Stufenloser Zugang | Ja/Nein | Vorgabe `false` |
| `url` | Website | Adresse (URL) |  |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="venue_info" custom:title="Example"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/venue_info.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
