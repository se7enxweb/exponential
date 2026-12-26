# Arzneimittel (`drug_info`)

Die Eckdaten eines Arzneimittels: Wirkstoff, Darreichungsform, Stärke, Verschreibungspflicht und Hersteller, als schema.org-Drug.

Der Tag nennt Fakten; er ersetzt keinen fachlichen Rat.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `plus-lg` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=drug_info` einschalten |
| Inline | nein (Block) |
| Inhalt | Absätze, Listen, Tabellen und Block-Tags |
| schema.org | `Drug` (JSON-LD) |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `title` | Titel | Text | Pflicht; –200 |
| `substance` | Wirkstoff | Text | Pflicht; –200 |
| `form` | Darreichungsform | Text | –60 |
| `strength` | Stärke | Text | –60 |
| `prescription` | Verschreibung | Auswahl | Vorgabe `rx`; `otc` (Rezeptfrei), `pharmacy` (Apothekenpflichtig), `rx` (Verschreibungspflichtig) |
| `manufacturer` | Hersteller | Text | –200 |
| `atc` | ATC-Code | Text | –10 |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="drug_info" custom:title="Example" custom:substance="Example" custom:strength="400 mg"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/drug_info.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
