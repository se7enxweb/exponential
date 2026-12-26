# Benchmark-Ergebnisse (`benchmark_results`)

Vergleicht Messergebnisse von Systemen oder Versionen als Balken und nennt, ob höher oder niedriger besser ist.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `speedometer2` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=benchmark_results` einschalten |
| Inline | nein (Block) |
| Inhalt | Absätze, Listen, Tabellen und Block-Tags |
| Ausgaben | Web, E-Mail (eigenes Template), Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `title` | Titel | Text | –200 |
| `data` | Daten | Mehrzeiliger Text | Pflicht; –8000 |
| `unit` | Einheit | Text | –20 |
| `better` | Besser ist | Auswahl | Vorgabe `higher`; `higher` (Höher), `lower` (Niedriger) |
| `method` | Methode | Text | –300 |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="benchmark_results" custom:data="Version A=1240;Version B=1810;Version C=2075" custom:method="1000 requests, 8 workers"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/benchmark_results.tpl` und `.../ezxmltags/email/benchmark_results.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
