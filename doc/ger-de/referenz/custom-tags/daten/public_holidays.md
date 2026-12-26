# Feiertage (`public_holidays`)

Eine Liste der Feiertage mit Datum und den Regionen, in denen sie gelten.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `calendar3` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=public_holidays` einschalten |
| Inline | nein (Block) |
| Inhalt | nichts (das Tag ist leer) |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `title` | Titel | Text | –200 |
| `data` | Daten: Name, Regionen | Mehrzeiliger Text | Pflicht; –8000 |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="public_holidays" custom:data="2027-01-01=New Year&#x27;s Day, all;2027-10-03=Day of German Unity, all"></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/public_holidays.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
