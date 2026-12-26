# Anwendung (`software_application`)

Eine Anwendung mit Kategorie, Betriebssystemen, Version, Lizenz und Preis, als schema.org-SoftwareApplication ausgezeichnet.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `laptop` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=software_application` einschalten |
| Inline | nein (Block) |
| Inhalt | Absätze, Listen, Tabellen und Block-Tags |
| Erlaubte Kind-Tags | `system_requirements` |
| schema.org | `SoftwareApplication` (JSON-LD) |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `title` | Titel | Text | Pflicht; –200 |
| `category` | Kategorie | Auswahl | Vorgabe `BusinessApplication`; `BusinessApplication` (Geschäftlich), `DeveloperApplication` (Entwicklung), `EducationalApplication` (Bildung), `GameApplication` (Spiel), `MultimediaApplication` (Multimedia), `UtilitiesApplication` (Werkzeug) |
| `os` | Betriebssysteme | Text | –200 |
| `version` | Version | Text | –40 |
| `license` | Lizenz | Text | –100 |
| `price` | Preis | Text | –40 |
| `url` | Download oder Website | Adresse (URL) |  |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="software_application" custom:title="Example"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/software_application.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
