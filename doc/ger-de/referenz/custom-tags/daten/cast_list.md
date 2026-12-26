# Besetzung (`cast_list`)

Besetzung und Team einer Produktion: Rolle oder Funktion und Person, etwa für ein Theaterstück, einen Film oder ein Konzert.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `people` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=cast_list` einschalten |
| Inline | nein (Block) |
| Inhalt | nichts (das Tag ist leer) |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `title` | Titel | Text | –200 |
| `data` | Rollen mit Personen | Mehrzeiliger Text | Pflicht; –8000 |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="cast_list" custom:data="Hamlet=A. Actor;Ophelia=B. Actress;Director=C. Director"></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/cast_list.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
