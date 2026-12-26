# Dokumentinformationen (`document_metadata`)

Die Metadaten eines Dokuments: Kennung, Version, Status, Sprache, Autor und Daten.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `file-earmark` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=document_metadata` einschalten |
| Inline | nein (Block) |
| Inhalt | nichts (das Tag ist leer) |
| schema.org | `DigitalDocument` (JSON-LD) |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `title` | Titel | Text | –200 |
| `identifier` | Kennung | Text | –100 |
| `version` | Version | Text | –40 |
| `status` | Status | Auswahl | Vorgabe `approved`; `draft` (Entwurf), `in_review` (In Prüfung), `approved` (Freigegeben), `superseded` (Ersetzt), `withdrawn` (Zurückgezogen) |
| `language` | Sprache | Text | –20 |
| `author` | Autor | Text | –200 |
| `created` | Erstellt | Datum |  |
| `modified` | Zuletzt geändert | Datum |  |
| `valid_until` | Gültig bis | Datum |  |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="document_metadata" custom:identifier="POL-2026-014" custom:language="en"></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/document_metadata.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
