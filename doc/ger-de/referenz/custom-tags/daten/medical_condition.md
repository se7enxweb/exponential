# Erkrankung (`medical_condition`)

Beschreibt eine Erkrankung: weitere Namen, Symptome, Ursachen, Risikofaktoren, Diagnose und Behandlung, als schema.org-MedicalCondition.

Der Tag nennt Fakten; er ersetzt keinen fachlichen Rat.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `clipboard-check` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=medical_condition` einschalten |
| Inline | nein (Block) |
| Inhalt | Absätze, Listen, Tabellen und Block-Tags |
| schema.org | `MedicalCondition` (JSON-LD) |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `title` | Titel | Text | Pflicht; –200 |
| `also` | Auch genannt | Text | –200 |
| `code` | ICD-Code | Text | –20 |
| `symptoms` | Symptome | Mehrzeiliger Text | –1000 |
| `causes` | Ursachen | Mehrzeiliger Text | –1000 |
| `risk` | Risikofaktoren | Mehrzeiliger Text | –1000 |
| `treatment` | Behandlung | Mehrzeiliger Text | –1000 |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="medical_condition" custom:title="Example"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/medical_condition.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
