# Protokolleintrag (`changelog_entry`)

Eine Version in einem Änderungsprotokoll mit Datum und Art der Änderung; die Änderungen stehen darin.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `tag` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=changelog_entry` einschalten |
| Inline | nein (Block) |
| Inhalt | Absätze, Listen, Tabellen und Block-Tags |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `version` | Version | Text | Pflicht; –40 |
| `date` | Veröffentlicht am | Datum |  |
| `kind` | Art | Auswahl | Vorgabe `release`; `release` (Version), `added` (Hinzugefügt), `changed` (Geändert), `fixed` (Behoben), `removed` (Entfernt), `security` (Sicherheit) |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="changelog_entry" custom:version="6.0.15"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/changelog_entry.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
