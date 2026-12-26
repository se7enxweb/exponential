# Ausschreibung (`tender_notice`)

Eine öffentliche Ausschreibung mit Vergabestelle, Aktenzeichen, Verfahren, geschätztem Auftragswert, Frist und Bezugsquelle der Unterlagen.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `briefcase` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=tender_notice` einschalten |
| Inline | nein (Block) |
| Inhalt | Absätze, Listen, Tabellen und Block-Tags |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `title` | Titel | Text | Pflicht; –200 |
| `authority` | Vergabestelle | Text | Pflicht; –200 |
| `reference` | Aktenzeichen | Text | –60 |
| `procedure` | Verfahren | Auswahl | Vorgabe `open`; `open` (Offenes Verfahren), `restricted` (Nichtoffenes Verfahren), `negotiated` (Verhandlungsverfahren) |
| `cpv` | CPV-Code | Text | –12 |
| `value` | Geschätzter Auftragswert | Text | –60 |
| `deadline` | Frist | Datum | Pflicht |
| `documents` | Vergabeunterlagen | Adresse (URL) |  |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="tender_notice" custom:title="Example" custom:authority="Example" custom:deadline="2026-12-26"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/tender_notice.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
