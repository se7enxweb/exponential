# Rechtsnorm (`legislation_reference`)

Ein Verweis im Text auf ein Gesetz oder eine Verordnung und deren Abschnitt, etwa § 5 TMG oder Art. 6 DSGVO, mit dem amtlichen Text verlinkt.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `journal-check` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=legislation_reference` einschalten |
| Inline | ja |
| Inhalt | nichts (das Tag ist leer) |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `act` | Gesetz | Text | Pflicht; –60 |
| `section` | Abschnitt | Text | –60 |
| `url` | Amtlicher Text | Adresse (URL) |  |
| `full_name` | Voller Name | Text | –300 |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="legislation_reference" custom:act="GDPR" custom:section="Art. 6 (1) f"></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/legislation_reference.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
