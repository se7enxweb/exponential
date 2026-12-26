# Himmelskörper (`celestial_body`)

Die Daten eines Planeten, Mondes, Sterns oder anderen Körpers: Art, Masse, Radius, Entfernung, Umlaufzeit und Entdeckung.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `moon` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=celestial_body` einschalten |
| Inline | nein (Block) |
| Inhalt | Absätze, Listen, Tabellen und Block-Tags |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `title` | Titel | Text | Pflicht; –200 |
| `type` | Art | Auswahl | Vorgabe `planet`; `planet` (Planet), `dwarf` (Zwergplanet), `moon` (Mond), `star` (Stern), `asteroid` (Asteroid), `comet` (Komet), `galaxy` (Galaxie) |
| `mass` | Masse | Text | –40 |
| `radius` | Mittlerer Radius | Zahl | 0– |
| `distance` | Entfernung | Text | –60 |
| `orbit` | Umlaufzeit | Text | –40 |
| `discovered` | Entdeckt | Text | –100 |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="celestial_body" custom:title="Example" custom:mass="5.97 × 10²⁴ kg"><paragraph>Text</paragraph></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/celestial_body.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
