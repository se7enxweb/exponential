# Buch (`book`)

Ein Buch mit Autor, Verlag, Jahr, ISBN, Seitenzahl und Auflage, als schema.org-Book ausgezeichnet.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `book` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=book` einschalten |
| Inline | nein (Block) |
| Inhalt | Absätze, Listen, Tabellen und Block-Tags |
| schema.org | `Book` (JSON-LD) |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `title` | Titel | Text | Pflicht; –200 |
| `author` | Autor | Text | Pflicht; –200 |
| `publisher` | Verlag | Text | –200 |
| `year` | Jahr | Zahl | 1000–9999 |
| `isbn` | ISBN | Text | –17 |
| `pages` | Seiten | Zahl | 1– |
| `edition` | Auflage | Text | –60 |
| `language` | Sprache | Text | –20 |
| `genre` | Genre | Text | –100 |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="book" custom:title="Example" custom:author="Example"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/book.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
