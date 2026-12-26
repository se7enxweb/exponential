# Konjugationstabelle (`conjugation_table`)

Die Formen eines Verbs nach Person in einer oder mehreren Zeiten, etwa für einen Sprachkurs.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `translate` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=conjugation_table` einschalten |
| Inline | nein (Block) |
| Inhalt | nichts (das Tag ist leer) |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `title` | Titel | Text | –200 |
| `data` | Personen mit einer Form je Zeit | Mehrzeiliger Text | Pflicht; –8000 |
| `series` | Zeiten | Text | –400 |
| `lang` | Sprache | Text | Vorgabe `de`; –10 |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="conjugation_table" custom:data="ich=bin, war;du=bist, warst;er/sie/es=ist, war" custom:series="Present, Past"></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/conjugation_table.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
