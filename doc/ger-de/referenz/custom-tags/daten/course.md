# Kurs (`course`)

Ein Kurs mit Anbieter, Kursnummer, Niveau, Dauer, Sprache und Preis, als schema.org-Course ausgezeichnet.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `easel` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=course` einschalten |
| Inline | nein (Block) |
| Inhalt | Absätze, Listen, Tabellen und Block-Tags |
| schema.org | `Course` (JSON-LD) |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `title` | Titel | Text | Pflicht; –200 |
| `provider` | Anbieter | Text | –200 |
| `code` | Kursnummer | Text | –40 |
| `level` | Niveau | Auswahl | Vorgabe ``; `` (Alle), `beginner` (Einsteiger), `intermediate` (Fortgeschritten), `expert` (Experte) |
| `hours` | Lernstunden | Zahl | 0– |
| `language` | Sprache | Text | –20 |
| `mode` | Form | Auswahl | Vorgabe `onsite`; `onsite` (Vor Ort), `online` (Online), `blended` (Gemischt) |
| `price` | Preis | Text | –40 |
| `url` | Anmeldung | Adresse (URL) |  |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="course" custom:title="Example"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/course.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
