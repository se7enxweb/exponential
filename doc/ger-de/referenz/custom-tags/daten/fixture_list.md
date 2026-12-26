# Spielplan (`fixture_list`)

Die kommenden Spiele einer Mannschaft oder eines Wettbewerbs mit Datum, Uhrzeit, Gegner und Ort.

Jede Zeile ist `datum=uhrzeit, begegnung, ort`, das Datum als JJJJ-MM-TT.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `calendar3` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=fixture_list` einschalten |
| Inline | nein (Block) |
| Inhalt | nichts (das Tag ist leer) |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `title` | Titel | Text | –200 |
| `data` | Spiele: Uhrzeit, Begegnung, Ort | Mehrzeiliger Text | Pflicht; –8000 |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="fixture_list" custom:data="2027-02-06=19:30, FC North - City United, Stadium;2027-02-13=15:00, Riverside - FC North, River Park"></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/fixture_list.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
