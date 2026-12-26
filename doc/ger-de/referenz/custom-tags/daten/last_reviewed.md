# Prüfdatum (`last_reviewed`)

Nennt, wann der Inhalt zuletzt von einer Fachperson geprüft wurde, und von wem, etwa bei medizinischen oder rechtlichen Seiten.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `clipboard-check` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=last_reviewed` einschalten |
| Inline | nein (Block) |
| Inhalt | nichts (das Tag ist leer) |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `date` | Geprüft am | Datum | Pflicht |
| `reviewer` | Geprüft von | Text | –200 |
| `next` | Nächste Prüfung | Datum |  |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="last_reviewed" custom:date="2026-11-30" custom:reviewer="Dr. A. Example"></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/last_reviewed.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
