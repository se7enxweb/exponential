# Organisationsprofil (`organization_profile`)

Die Eckdaten einer Organisation: Firmenname, Gründungsjahr, Sitz, Größe, Branche und Registereintrag, als schema.org-Organization ausgezeichnet.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `building` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=organization_profile` einschalten |
| Inline | nein (Block) |
| Inhalt | Absätze, Listen, Tabellen und Block-Tags |
| schema.org | `Organization` (JSON-LD) |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `title` | Titel | Text | Pflicht; –200 |
| `legal_name` | Firmenname | Text | –200 |
| `founded` | Gegründet | Zahl | 1000–9999 |
| `headquarters` | Sitz | Text | –200 |
| `employees` | Beschäftigte | Zahl | 0– |
| `sector` | Branche | Text | –100 |
| `registration` | Registereintrag | Text | –100 |
| `url` | Website | Adresse (URL) |  |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="organization_profile" custom:title="Example"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/organization_profile.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
