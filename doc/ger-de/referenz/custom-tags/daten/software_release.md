# Softwareversion (`software_release`)

Eine Version einer Software mit Versionsnummer, Datum, Stabilität und Download, mit den Hinweisen darin.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `tag` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=software_release` einschalten |
| Inline | nein (Block) |
| Inhalt | Absätze, Listen, Tabellen und Block-Tags |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `product` | Produkt | Text | Pflicht; –200 |
| `version` | Version | Text | Pflicht; –40 |
| `date` | Veröffentlicht | Datum |  |
| `channel` | Kanal | Auswahl | Vorgabe `stable`; `stable` (Stabil), `lts` (Langzeitunterstützung), `beta` (Beta), `alpha` (Alpha) |
| `support_until` | Unterstützt bis | Datum |  |
| `url` | Download | Adresse (URL) |  |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="software_release" custom:product="Example" custom:version="Example"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/software_release.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
