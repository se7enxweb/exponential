# Nachweis (`credential_info`)

Ein Abschluss, Zertifikat oder Abzeichen einer Person, mit Aussteller, Datum und einer Adresse zur Prüfung.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `shield-check` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=credential_info` einschalten |
| Inline | nein (Block) |
| Inhalt | Absätze, Listen, Tabellen und Block-Tags |
| schema.org | `EducationalOccupationalCredential` (Microdata) |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `title` | Titel | Text | Pflicht; –200 |
| `category` | Art | Auswahl | Vorgabe `certificate`; `degree` (Abschluss), `certificate` (Zertifikat), `license` (Lizenz), `badge` (Abzeichen) |
| `issuer` | Ausgestellt von | Text | –200 |
| `issued` | Ausgestellt am | Datum |  |
| `expires` | Gültig bis | Datum |  |
| `verify` | Adresse zur Prüfung | Adresse (URL) |  |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="credential_info" custom:title="Example"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/credential_info.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
