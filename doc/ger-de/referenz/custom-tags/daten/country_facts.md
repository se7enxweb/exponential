# Länderdaten (`country_facts`)

Die Eckdaten eines Landes: Hauptstadt, Einwohner, Fläche, Sprachen, Währung, Vorwahl und Zeitzone, als schema.org-Country.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `globe` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=country_facts` einschalten |
| Inline | nein (Block) |
| Inhalt | Absätze, Listen, Tabellen und Block-Tags |
| schema.org | `Country` (Microdata) |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `title` | Land | Text | Pflicht; –200 |
| `capital` | Hauptstadt | Text | –100 |
| `population` | Einwohner | Zahl | 0– |
| `area` | Fläche | Zahl | 0– |
| `languages` | Sprachen | Text | –200 |
| `currency` | Währung | Text | –60 |
| `calling_code` | Vorwahl | Text | –8 |
| `timezone` | Zeitzone | Text | –60 |
| `iso` | ISO-Code | Text | –3 |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="country_facts" custom:title="Example"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/country_facts.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
