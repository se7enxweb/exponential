# Lizenzhinweis (`license_info`)

Nennt, unter welcher Lizenz ein Werk nachgenutzt werden darf, wer die Rechte hält, und verlinkt den Lizenztext.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `shield-check` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=license_info` einschalten |
| Inline | nein (Block) |
| Inhalt | nichts (das Tag ist leer) |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `license` | Lizenz | Auswahl | Pflicht; Vorgabe `cc_by`; `cc_by` (CC BY 4.0), `cc_by_sa` (CC BY-SA 4.0), `cc_by_nd` (CC BY-ND 4.0), `cc_by_nc` (CC BY-NC 4.0), `cc0` (CC0 1.0 (gemeinfrei)), `gpl` (GNU GPL v2 oder später), `gfdl` (GNU FDL 1.3), `odbl` (Open Database License), `reserved` (Alle Rechte vorbehalten) |
| `holder` | Rechteinhaber | Text | –200 |
| `year` | Jahr | Zahl | 1000–9999 |
| `url` | Adresse der Lizenz | Adresse (URL) |  |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="license_info" custom:license="cc_by"></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/license_info.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
