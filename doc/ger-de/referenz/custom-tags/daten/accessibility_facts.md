# Angaben zur Barrierefreiheit (`accessibility_facts`)

Nennt die Barrierefreiheit eines Ortes oder einer Veranstaltung, etwa stufenlosen Zugang, barrierefreie Toiletten, Induktionsschleifen und Gebärdensprache.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `person-check` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=accessibility_facts` einschalten |
| Inline | nein (Block) |
| Inhalt | Absätze, Listen, Tabellen und Block-Tags |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `title` | Titel | Text | –200 |
| `step_free` | Stufenloser Zugang | Ja/Nein | Vorgabe `false` |
| `toilet` | Barrierefreie Toilette | Ja/Nein | Vorgabe `false` |
| `parking` | Behindertenparkplatz | Ja/Nein | Vorgabe `false` |
| `hearing_loop` | Induktionsschleife | Ja/Nein | Vorgabe `false` |
| `sign_language` | Gebärdensprache | Ja/Nein | Vorgabe `false` |
| `assistance_dogs` | Assistenzhunde willkommen | Ja/Nein | Vorgabe `false` |
| `contact` | Kontakt für Fragen | Text | –200 |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="accessibility_facts"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/accessibility_facts.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
