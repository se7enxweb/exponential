# Einnahmeplan (`dosage_schedule`)

Wann welches Arzneimittel eingenommen wird: morgens, mittags, abends und zur Nacht, mit Hinweisen, etwa aus einem Medikationsplan.

Der Tag nennt Fakten; er ersetzt keinen fachlichen Rat.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `clock` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=dosage_schedule` einschalten |
| Inline | nein (Block) |
| Inhalt | nichts (das Tag ist leer) |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `title` | Titel | Text | –200 |
| `data` | Arzneimittel: morgens, mittags, abends, nachts, Hinweis | Mehrzeiliger Text | Pflicht; –8000 |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="dosage_schedule" custom:data="Ibuprofen 400 mg=1,0,1,0,with food;Vitamin D=1,0,0,0,"></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/dosage_schedule.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
