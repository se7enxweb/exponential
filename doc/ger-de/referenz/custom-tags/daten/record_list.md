# Rekorde (`record_list`)

Eine Liste von Rekorden mit Inhaber, Leistung, Datum und Ort, etwa Vereins- oder Weltrekorde.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `stars` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=record_list` einschalten |
| Inline | nein (Block) |
| Inhalt | nichts (das Tag ist leer) |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `title` | Titel | Text | –200 |
| `data` | Disziplinen: Leistung, Inhaber, Datum, Ort | Mehrzeiliger Text | Pflicht; –8000 |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="record_list" custom:data="100 m=9.58 s, U. Bolt, 2009-08-16, Berlin"></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/record_list.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
