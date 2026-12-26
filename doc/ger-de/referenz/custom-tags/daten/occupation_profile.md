# Berufsprofil (`occupation_profile`)

Beschreibt einen Beruf: Aufgaben, Qualifikationen, übliches Gehalt und Aussichten, als schema.org-Occupation ausgezeichnet.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `person-badge` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=occupation_profile` einschalten |
| Inline | nein (Block) |
| Inhalt | Absätze, Listen, Tabellen und Block-Tags |
| schema.org | `Occupation` (JSON-LD) |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `title` | Titel | Text | Pflicht; –200 |
| `code` | Berufskennziffer | Text | –40 |
| `qualifications` | Qualifikationen | Text | –300 |
| `skills` | Fähigkeiten | Text | –300 |
| `salary` | Übliches Gehalt | Text | –100 |
| `outlook` | Aussichten | Auswahl | Vorgabe `stable`; `growing` (Wachsend), `stable` (Stabil), `declining` (Rückläufig) |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="occupation_profile" custom:title="Example" custom:code="ISCO 2512"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/occupation_profile.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
