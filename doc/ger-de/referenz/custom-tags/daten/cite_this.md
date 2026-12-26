# Zitiervorschlag (`cite_this`)

Gibt Lesern ein fertiges Zitat der Seite im Stil APA, MLA oder Chicago, mit einer Schaltfläche zum Kopieren.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `journal-check` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=cite_this` einschalten |
| Inline | nein (Block) |
| Inhalt | nichts (das Tag ist leer) |
| Ausgaben | Web, E-Mail, Druck |
| Skript | `customtags/data_copy.js` (verbessert nur, ohne Skript lesbar) |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `author` | Autor | Text | –300 |
| `title` | Titel | Text | Pflicht; –200 |
| `publisher` | Herausgeber oder Website | Text | –200 |
| `date` | Veröffentlicht | Datum |  |
| `url` | Adresse | Adresse (URL) | Pflicht |
| `style` | Stil | Auswahl | Vorgabe `apa`; `apa` (APA), `mla` (MLA), `chicago` (Chicago) |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="cite_this" custom:author="Example, A." custom:title="Example" custom:url="https://example.org/article"></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/cite_this.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
