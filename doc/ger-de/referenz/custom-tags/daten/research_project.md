# Forschungsprojekt (`research_project`)

Ein Forschungsprojekt mit Leitung, Partnern, Laufzeit, Status und Förderung, als schema.org-ResearchProject ausgezeichnet.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `lightning` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=research_project` einschalten |
| Inline | nein (Block) |
| Inhalt | Absätze, Listen, Tabellen und Block-Tags |
| Erlaubte Kind-Tags | `grant_info` |
| schema.org | `ResearchProject` (JSON-LD) |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `title` | Titel | Text | Pflicht; –200 |
| `acronym` | Akronym | Text | –40 |
| `lead` | Leitung | Text | –200 |
| `partners` | Partner | Text | –400 |
| `start` | Beginn | Datum |  |
| `end` | Ende | Datum |  |
| `status` | Status | Auswahl | Vorgabe `running`; `planned` (Geplant), `running` (Laufend), `completed` (Abgeschlossen) |
| `url` | Projektwebsite | Adresse (URL) |  |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="research_project" custom:title="Example"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/research_project.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
