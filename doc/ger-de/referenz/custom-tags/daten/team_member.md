# Teammitglied (`team_member`)

Ein Mitglied einer Teamübersicht mit Name, Rolle, Abteilung und Kontaktadresse.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `person` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=team_member` einschalten |
| Inline | nein (Block) |
| Inhalt | Absätze, Listen, Tabellen und Block-Tags |
| schema.org | `Person` (Microdata) |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `name` | Name | Text | Pflicht; –200 |
| `role` | Rolle | Text | –100 |
| `department` | Abteilung | Text | –100 |
| `contact` | Kontaktadresse | Adresse (URL) | https,mailto |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="team_member" custom:name="Example"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/team_member.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
