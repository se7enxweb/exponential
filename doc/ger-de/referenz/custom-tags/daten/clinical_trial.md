# Klinische Studie (`clinical_trial`)

Eine klinische Studie mit Registernummer, Phase, Erkrankung, Status, Sponsor und Teilnehmerzahl, als schema.org-MedicalTrial.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `clipboard-check` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=clinical_trial` einschalten |
| Inline | nein (Block) |
| Inhalt | Absätze, Listen, Tabellen und Block-Tags |
| schema.org | `MedicalTrial` (JSON-LD) |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `title` | Titel | Text | Pflicht; –200 |
| `registry` | Registernummer | Text | –40 |
| `phase` | Phase | Auswahl | Vorgabe `2`; `1` (Phase 1), `2` (Phase 2), `3` (Phase 3), `4` (Phase 4) |
| `condition` | Erkrankung | Text | –200 |
| `status` | Status | Auswahl | Vorgabe `recruiting`; `recruiting` (Rekrutierend), `active` (Laufend), `completed` (Abgeschlossen), `terminated` (Abgebrochen) |
| `sponsor` | Sponsor | Text | –200 |
| `enrollment` | Teilnehmende | Zahl | 0– |
| `url` | Registereintrag | Adresse (URL) |  |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="clinical_trial" custom:title="Example" custom:registry="NCT01234567"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/clinical_trial.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
