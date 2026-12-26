# Norm (`standard_reference`)

Ein Verweis im Text auf eine technische Norm wie ISO 9001:2015 oder EN 301 549, mit Titel und Status.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `bookmark` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=standard_reference` einschalten |
| Inline | ja |
| Inhalt | nichts (das Tag ist leer) |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `number` | Nummer | Text | Pflicht; –60 |
| `title` | Titel | Text | –300 |
| `status` | Status | Auswahl | Vorgabe `current`; `current` (Gültig), `draft` (Entwurf), `withdrawn` (Zurückgezogen) |
| `url` | Adresse | Adresse (URL) |  |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="standard_reference" custom:number="ISO 9001:2015"></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/standard_reference.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
