# Vokabelliste (`vocabulary_list`)

Wörter in einer Sprache mit Übersetzung und optionalem Beispiel, etwa für eine Sprachlektion.

Jede Zeile ist `wort=übersetzung`; ein zweiter Wert nach einem Komma ist ein Beispielsatz.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `translate` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=vocabulary_list` einschalten |
| Inline | nein (Block) |
| Inhalt | nichts (das Tag ist leer) |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `title` | Titel | Text | –200 |
| `data` | Wörter mit Übersetzungen | Mehrzeiliger Text | Pflicht; –8000 |
| `from_lang` | Sprache der Wörter | Text | Vorgabe `de`; –10 |
| `to_lang` | Sprache der Übersetzungen | Text | Vorgabe `en`; –10 |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="vocabulary_list" custom:data="der Tisch=the table;die Stadt=the city"></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/vocabulary_list.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
