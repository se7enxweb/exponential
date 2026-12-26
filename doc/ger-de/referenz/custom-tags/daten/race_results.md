# Rennergebnis (`race_results`)

Die Zieleinlaufliste eines Rennens mit Zeiten, Abständen und Punkten, etwa eines Marathons oder Autorennens.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `speedometer` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=race_results` einschalten |
| Inline | nein (Block) |
| Inhalt | nichts (das Tag ist leer) |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `title` | Titel | Text | –200 |
| `data` | Teilnehmer: Zeit, Team oder Land | Mehrzeiliger Text | Pflicht; –8000 |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="race_results" custom:data="A. Runner=2:05:41, KEN;B. Fast=2:06:12, ETH"></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/race_results.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
