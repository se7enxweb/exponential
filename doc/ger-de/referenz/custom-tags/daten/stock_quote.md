# Kursangabe (`stock_quote`)

Der Kurs einer Aktie oder eines Index zu einem Zeitpunkt mit seiner Veränderung, von Hand aus einer Quelle übernommen, etwa in einer Investorenmeldung.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `graph-up-arrow` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=stock_quote` einschalten |
| Inline | nein (Block) |
| Inhalt | Absätze, Listen, Tabellen und Block-Tags |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `symbol` | Kürzel | Text | Pflicht; –20 |
| `title` | Name | Text | –200 |
| `exchange` | Börse | Text | –60 |
| `price` | Kurs | Zahl | Pflicht |
| `currency` | Währung | Text | Vorgabe `EUR`; –3 |
| `change` | Veränderung | Zahl |  |
| `as_of` | Stand | Datum |  |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="stock_quote" custom:symbol="EXP" custom:price="3"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/stock_quote.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
