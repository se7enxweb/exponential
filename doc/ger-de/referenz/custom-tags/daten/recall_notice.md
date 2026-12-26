# Produktrückruf (`recall_notice`)

Ein Produktrückruf mit Produkt, Chargennummern, Verkaufszeitraum, Gefahr und dem, was Kunden tun sollen.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `exclamation-triangle` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=recall_notice` einschalten |
| Inline | nein (Block) |
| Inhalt | Absätze, Listen, Tabellen und Block-Tags |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `title` | Produkt | Text | Pflicht; –200 |
| `batches` | Chargennummern | Text | –300 |
| `sold` | Verkauft im Zeitraum | Text | –100 |
| `hazard` | Gefahr | Mehrzeiliger Text | –1000 |
| `action` | Was zu tun ist | Mehrzeiliger Text | –1000 |
| `date` | Datum des Rückrufs | Datum | Pflicht |
| `contact` | Hotline | Text | –100 |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="recall_notice" custom:title="Example" custom:date="2026-12-26"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/recall_notice.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
