# Sportlerprofil (`athlete_profile`)

Die Eckdaten eines Sportlers: Sportart, Verein, Position, Nationalität, Größe und größte Erfolge.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `person-badge` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=athlete_profile` einschalten |
| Inline | nein (Block) |
| Inhalt | Absätze, Listen, Tabellen und Block-Tags |
| schema.org | `Person` (Microdata) |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `title` | Name | Text | Pflicht; –200 |
| `sport` | Sportart | Text | –60 |
| `team` | Verein | Text | –100 |
| `position` | Position | Text | –60 |
| `nationality` | Nationalität | Text | –60 |
| `height` | Größe | Zahl | 50–260 |
| `achievements` | Erfolge | Text | –400 |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="athlete_profile" custom:title="Example"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/athlete_profile.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
