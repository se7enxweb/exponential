# Literatureintrag (`bibliography_entry`)

Ein Werk in einem Literaturverzeichnis: Autor, Titel, Sammelwerk, Jahr, Verlag, Seiten, DOI und Adresse.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `bookmark` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=bibliography_entry` einschalten |
| Inline | nein (Block) |
| Inhalt | nichts (das Tag ist leer) |
| schema.org | `CreativeWork` (Microdata) |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `author` | Autor | Text | Pflicht; –300 |
| `title` | Titel | Text | Pflicht; –200 |
| `container` | Zeitschrift oder Buch | Text | –300 |
| `year` | Jahr | Zahl | 1000–9999 |
| `publisher` | Verlag | Text | –200 |
| `pages` | Seiten | Text | –30 |
| `doi` | DOI | Text | –200 |
| `url` | Adresse | Adresse (URL) |  |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="bibliography_entry" custom:author="Berners-Lee, T." custom:title="Example" custom:year="1989"></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/bibliography_entry.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
