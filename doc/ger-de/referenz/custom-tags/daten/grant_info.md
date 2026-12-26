# Förderung (`grant_info`)

Nennt die Förderung eines Projekts: Förderer, Programm, Förderkennzeichen, Betrag und Laufzeit, als schema.org-Grant ausgezeichnet.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `bank` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=grant_info` einschalten |
| Inline | nein (Block) |
| Inhalt | Absätze, Listen, Tabellen und Block-Tags |
| schema.org | `MonetaryGrant` (JSON-LD) |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `funder` | Förderer | Text | Pflicht; –200 |
| `program` | Programm | Text | –200 |
| `number` | Förderkennzeichen | Text | –60 |
| `amount` | Betrag | Zahl | 0– |
| `currency` | Währung | Text | Vorgabe `EUR`; –3 |
| `start` | Von | Datum |  |
| `end` | Bis | Datum |  |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="grant_info" custom:funder="Example"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/grant_info.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
