# Datenwörterbuch (`data_dictionary`)

Beschreibt die Felder eines Datensatzes oder Formulars: Name, Typ, ob Pflicht, und was sie bedeuten.

Jede Zeile ist `feld=typ,pflicht,beschreibung`; pflicht ist `yes` oder `no`.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `journal-text` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=data_dictionary` einschalten |
| Inline | nein (Block) |
| Inhalt | Absätze, Listen, Tabellen und Block-Tags |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `title` | Titel | Text | –200 |
| `data` | Felder | Mehrzeiliger Text | Pflicht; –8000 |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="data_dictionary" custom:data="id=integer,yes,Unique number of the record;name=text,yes,Name of the city;population=integer,no,Inhabitants on 31 December"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/data_dictionary.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
