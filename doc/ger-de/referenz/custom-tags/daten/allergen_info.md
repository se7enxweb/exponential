# Allergenkennzeichnung (`allergen_info`)

Kennzeichnet, welche der 14 Hauptallergene ein Gericht oder Produkt enthält oder enthalten kann, im Text und nicht nur mit Symbolen.

Verwenden Sie die Schlüssel `gluten`, `crustaceans`, `eggs`, `fish`, `peanuts`, `soy`, `milk`, `nuts`, `celery`, `mustard`, `sesame`, `sulphites`, `lupin` und `molluscs`, durch Kommas getrennt.

| | |
| --- | --- |
| Familie | Daten und Inhalte (`data`) |
| Seit | 6.0.15 |
| Symbol | `info-circle` |
| Im Standard-Set | nein, mit `EnabledLibraryTags[]=allergen_info` einschalten |
| Inline | nein (Block) |
| Inhalt | nichts (das Tag ist leer) |
| Ausgaben | Web, E-Mail, Druck |

## Attribute

| Name | Beschriftung | Typ | Regeln |
| --- | --- | --- | --- |
| `title` | Titel | Text | –200 |
| `contains` | Enthält | Text | –300 |
| `may_contain` | Kann Spuren enthalten von | Text | –300 |

## Beispiel

Gespeicherte Form (ezxml), wie sie der Editor schreibt:

```xml
<paragraph><custom name="allergen_info" custom:contains="gluten, milk, eggs" custom:may_contain="nuts"></custom></paragraph>
```

Template: `design/standard/templates/content/datatype/view/ezxmltags/allergen_info.tpl`. Eine Design-Erweiterung überschreibt es mit einer Datei gleichen Namens.

Siehe auch: [Die Datenfamilie](README.md) · [Custom-Tag-Definition (Englisch)](../../../../eng-us/reference/custom-tag-definition.md)
